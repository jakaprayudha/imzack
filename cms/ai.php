<?php
/**
 * AI article drafting with Claude (Anthropic PHP SDK).
 *
 * The API key is entered by the admin on the Account page and stored in
 * DATA_DIR/anthropic-key (outside the webroot, mode 600) — never in git.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/sanitize.php';

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\OverloadedException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;
use GuzzleHttp\Client as GuzzleClient;

const AI_MODEL = 'claude-opus-5-5';
const AI_KEY_FILE = DATA_DIR . '/anthropic-key';

function ai_sdk_available(): bool
{
    return is_file(__DIR__ . '/vendor/autoload.php');
}

function ai_key(): string
{
    $env = getenv('ANTHROPIC_API_KEY');
    if (is_string($env) && $env !== '') {
        return $env;
    }
    return is_file(AI_KEY_FILE) ? trim((string) file_get_contents(AI_KEY_FILE)) : '';
}

function ai_configured(): bool
{
    return ai_sdk_available() && ai_key() !== '';
}

function ai_save_key(string $key): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0700, true);
    }
    if ($key === '') {
        @unlink(AI_KEY_FILE);
        return;
    }
    file_put_contents(AI_KEY_FILE, $key, LOCK_EX);
    chmod(AI_KEY_FILE, 0600);
}

/** "sk-ant-…abcd" for display. */
function ai_key_hint(): string
{
    $key = ai_key();
    return $key === '' ? '' : substr($key, 0, 7) . '…' . substr($key, -4);
}

final class AiError extends RuntimeException
{
}

/**
 * Draft an article. Returns ['title','excerpt','content','tags','category'].
 *
 * @param array{topic:string, notes?:string, category?:string, language?:string, length?:string} $brief
 */
function ai_generate_article(array $brief): array
{
    if (!ai_sdk_available()) {
        throw new AiError('The AI library is not installed on the server yet.');
    }
    $key = ai_key();
    if ($key === '') {
        throw new AiError('Add your Claude API key on the Account page first.');
    }

    require_once __DIR__ . '/vendor/autoload.php';

    $words = ['short' => '500–700', 'medium' => '900–1,200', 'long' => '1,500–2,000'][$brief['length'] ?? 'medium'] ?? '900–1,200';
    $language = ($brief['language'] ?? 'en') === 'id' ? 'Indonesian (Bahasa Indonesia)' : 'English';
    $categories = ARTICLE_CATEGORIES;
    $categoryHint = isset($categories[$brief['category'] ?? ''])
        ? "Use the category \"{$brief['category']}\"."
        : 'Pick the best-fitting category.';

    $system = <<<TXT
You write articles for the engineering journal on the personal website of Zack Prayudha,
a software engineer and lecturer in Indonesia who builds healthcare information systems
(SIMRS, electronic medical records), enterprise platforms, AI/LLM integrations and IoT.
Readers are engineers, technical leads and students.

Write in a clear, practical, first-person voice grounded in real engineering trade-offs.
Prefer concrete examples, small code snippets where they help, and honest caveats over hype.
Do not invent personal anecdotes, client names, statistics, or citations; if a claim needs a
number, describe it qualitatively instead. The author will review and edit your draft.

Format the article body as clean HTML using only: <h2>, <h3>, <p>, <strong>, <em>, <ul>, <ol>,
<li>, <blockquote>, <pre><code>, <code>, <a href>. Do not include the title as a heading, no
<html>/<body> wrapper, no inline styles, no images.
TXT;

    $user = "Topic: {$brief['topic']}\n"
        . (trim($brief['notes'] ?? '') !== '' ? "Points to cover / notes from the author:\n{$brief['notes']}\n" : '')
        . "Language: {$language}\n"
        . "Length of the body: about {$words} words.\n"
        . $categoryHint;

    $schema = [
        'type' => 'object',
        'properties' => [
            'title' => ['type' => 'string', 'description' => 'Specific, engaging title (max ~80 characters)'],
            'excerpt' => ['type' => 'string', 'description' => 'One or two sentence summary for cards and link previews (max ~280 characters)'],
            'content' => ['type' => 'string', 'description' => 'Article body as HTML'],
            'tags' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => '3 to 5 short tags'],
            'category' => ['type' => 'string', 'enum' => array_keys($categories)],
        ],
        'required' => ['title', 'excerpt', 'content', 'tags', 'category'],
        'additionalProperties' => false,
    ];

    @set_time_limit(300);

    $client = new Client(
        apiKey: $key,
        requestOptions: [
            'transporter' => new GuzzleClient(['timeout' => 240.0]),
            'maxRetries' => 1,
        ],
        openTelemetry: false,
    );

    try {
        $message = $client->beta->messages->create(
            model: AI_MODEL,
            maxTokens: 16000,
            system: $system,
            messages: [['role' => 'user', 'content' => $user]],
            outputConfig: [
                'effort' => 'medium',
                'format' => ['type' => 'json_schema', 'schema' => $schema],
            ],
            // Retry on another model if this one declines for policy reasons.
            fallbacks: 'default',
            betas: ['server-side-fallback-2026-07-01'],
        );
    } catch (AuthenticationException | PermissionDeniedException) {
        throw new AiError('Claude rejected the API key. Check it on the Account page.');
    } catch (RateLimitException) {
        throw new AiError('Rate limit or credit limit reached. Try again in a minute, or check your Anthropic Console billing.');
    } catch (OverloadedException) {
        throw new AiError('Claude is busy right now. Please try again shortly.');
    } catch (APIStatusException $e) {
        error_log('[imzack ai] API error: ' . $e->getMessage());
        throw new AiError('Claude returned an error (' . $e->getType() . '). Please try again.');
    } catch (APIConnectionException $e) {
        error_log('[imzack ai] connection: ' . $e->getMessage());
        throw new AiError('Could not reach Claude (timeout or network). Please try again.');
    }

    if ($message->stopReason === 'refusal') {
        throw new AiError('Claude declined this topic. Try rephrasing the brief.');
    }
    if ($message->stopReason === 'max_tokens') {
        throw new AiError('The draft was too long and got cut off. Choose a shorter length.');
    }

    $data = null;
    foreach ($message->content as $block) {
        if ($block->type === 'text') {
            $data = json_decode($block->text, true);
            break;
        }
    }
    if (!is_array($data) || !isset($data['title'], $data['content'])) {
        throw new AiError('Claude returned an unexpected response. Please try again.');
    }

    $tags = array_slice(array_values(array_filter(array_map(
        fn ($t) => trim((string) $t),
        (array) ($data['tags'] ?? [])
    ))), 0, 6);

    return [
        'title' => mb_substr(trim((string) $data['title']), 0, 200),
        'excerpt' => mb_substr(trim((string) ($data['excerpt'] ?? '')), 0, 400),
        'content' => sanitize_html((string) $data['content']),
        'tags' => implode(', ', $tags),
        'category' => isset($categories[$data['category'] ?? '']) ? $data['category'] : 'engineering',
    ];
}
