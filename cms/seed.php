<?php
/**
 * First-run content: everything that was hard-coded on the static site.
 * Runs once, when the database file is created.
 */

declare(strict_types=1);

function seed(PDO $pdo): void
{
    $works = [
        // slug, title, kind, category, filters, description, tags, image, show_projects, show_products, featured
        ['simrs', 'SIMRS', 'project', 'Healthcare', 'Healthcare',
            'Integrated hospital information system designed to support healthcare operations, clinical workflows, and digital medical services.',
            'Healthcare, RME, Integration, Enterprise', 'assets/img/projects/simrs.webp', 1, 0, 1],
        ['medicine-ai', 'Medicine AI', 'product', 'Healthcare AI', 'AI,Healthcare',
            'Enterprise artificial intelligence platform designed to integrate intelligent capabilities into healthcare systems and clinical workflows.',
            'AI, LLM, Healthcare, Clinical, Analytics', 'assets/img/products/medicine.webp', 1, 1, 1],
        ['fusionledger', 'FusionLedger', 'product', 'Financial AI', 'AI,Enterprise',
            'Enterprise financial intelligence and accounting platform combining business workflows, financial data, and artificial intelligence.',
            'Financial AI, Accounting, Analytics, Enterprise', 'assets/img/products/fusionledger.webp', 1, 1, 1],
        ['medisafe', 'Medisafe', 'product', 'Healthcare', 'Healthcare',
            'Digital healthcare platform for clinics and Puskesmas supporting operational workflows and electronic medical records.',
            'RME, Clinic, Puskesmas, Healthcare', 'assets/img/products/medisafe.webp', 1, 1, 1],
        ['iot', 'IoT Monitoring Platform', 'project', 'IoT', 'IoT',
            'Internet of Things solutions connecting sensors, devices, monitoring systems, and digital dashboards.',
            'IoT, ESP8266, Sensors, Dashboard', 'assets/img/projects/iot-monitoring.webp', 1, 0, 1],
        ['enterprise', 'Enterprise Digital Platform', 'project', 'Enterprise', 'Enterprise',
            'Integrated digital platform designed to connect business processes, applications, data, and enterprise services.',
            'Enterprise, API, Integration, Analytics', 'assets/img/projects/erp.webp', 1, 0, 1],
        ['joinner', 'Joinner ERP', 'product', 'Enterprise ERP', 'Enterprise',
            'Enterprise resource planning platform designed to connect business operations, workflows, data, and organizational processes.',
            'ERP, Business, Operations, Enterprise', 'assets/img/products/joinner.webp', 0, 1, 0],
        ['koravo', 'Koravo', 'product', 'Digital Marketplace', '',
            'Digital marketplace platform designed to connect digital products, resources, services, and technology-driven solutions.',
            'Marketplace, Digital Products, Platform, Commerce', 'assets/img/products/koravo.webp', 0, 1, 1],
    ];

    $insertWork = $pdo->prepare(
        'INSERT INTO works (slug, title, kind, category, filters, description, tags, image,
                            show_projects, show_products, featured, sort_order, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'published\')'
    );
    foreach ($works as $i => $w) {
        $insertWork->execute([...$w, ($i + 1) * 10]);
    }

    $articles = [
        // slug, title, category, excerpt, tags, featured
        ['exploratory-data-analysis', 'Exploratory Data Analysis: Understanding Data Before Building Intelligence', 'ai',
            'Data analysis should begin with understanding the data itself. Exploratory Data Analysis provides a systematic approach to discovering patterns, anomalies, relationships, and quality issues before moving toward statistical or machine learning models.',
            'EDA, Data Analysis, Visualization, AI', 1],
        ['designing-enterprise-systems', 'Designing Enterprise Systems', 'architecture',
            'From business requirements to scalable architecture, integrations, APIs, and reliable digital platforms.',
            'Architecture, Enterprise', 0],
        ['building-digital-healthcare', 'Building Digital Healthcare', 'healthcare',
            'Engineering digital healthcare systems for complex clinical, operational, and administrative workflows.',
            'Healthcare, AI', 0],
        ['from-chatbots-to-intelligent-enterprise-systems', 'From Chatbots to Intelligent Enterprise Systems', 'ai',
            'Exploring how large language models can become components inside real-world enterprise workflows.',
            'AI, LLM', 0],
        ['building-maintainable-software', 'Building Maintainable Software', 'engineering',
            'Principles for designing software that remains understandable, testable, maintainable, and scalable.',
            'Engineering, API', 0],
        ['designing-iot-monitoring-systems', 'Designing IoT Monitoring Systems', 'engineering',
            'Connecting sensors, devices, data pipelines, monitoring dashboards, and intelligent alert systems.',
            'Engineering, IoT', 0],
    ];

    // Planned topics start as drafts: they are not shown until written and published.
    $insertArticle = $pdo->prepare(
        'INSERT INTO articles (slug, title, category, excerpt, tags, featured, status)
         VALUES (?, ?, ?, ?, ?, ?, \'draft\')'
    );
    foreach ($articles as $a) {
        $insertArticle->execute($a);
    }
}
