/* =========================================================
   ZACK PORTFOLIO
   Project & Product Data
   ---------------------------------------------------------
   Source for pages/project-detail.html?project=<key>.
   To add details to a project, extend its entry here —
   optional fields: overview (array of paragraphs),
   highlights (array of strings), link ({ label, url }).
   ========================================================= */

const PROJECT_DATA = {
  simrs: {
    title: "SIMRS",
    kind: "Project",
    category: "Healthcare",
    image: "projects/simrs.webp",
    description:
      "Integrated hospital information system designed to support healthcare operations, clinical workflows, and digital medical services.",
    tags: ["Healthcare", "RME", "Integration", "Enterprise"],
  },

  "medicine-ai": {
    title: "Medicine AI",
    kind: "Product",
    category: "Healthcare AI",
    image: "projects/medicine-ai.webp",
    description:
      "Enterprise artificial intelligence platform designed to integrate intelligent capabilities into healthcare systems and clinical workflows.",
    tags: ["AI", "LLM", "Healthcare", "Clinical", "Analytics"],
  },

  fusionledger: {
    title: "FusionLedger",
    kind: "Product",
    category: "Financial AI",
    image: "projects/fusionledger.webp",
    description:
      "Enterprise financial intelligence and accounting platform combining business workflows, financial data, and artificial intelligence.",
    tags: ["Financial AI", "Accounting", "Analytics", "Enterprise"],
  },

  medisafe: {
    title: "Medisafe",
    kind: "Product",
    category: "Healthcare",
    image: "projects/medisafe.webp",
    description:
      "Digital healthcare platform for clinics and Puskesmas supporting operational workflows and electronic medical records.",
    tags: ["Healthcare", "RME", "Clinic", "Puskesmas"],
  },

  joinner: {
    title: "Joinner ERP",
    kind: "Product",
    category: "Enterprise ERP",
    image: "products/joinner.webp",
    description:
      "Enterprise resource planning platform designed to connect business operations, workflows, data, and organizational processes.",
    tags: ["ERP", "Business", "Operations", "Enterprise"],
  },

  koravo: {
    title: "Koravo",
    kind: "Product",
    category: "Digital Marketplace",
    image: "products/koravo.webp",
    description:
      "Digital marketplace platform designed to connect digital products, resources, services, and technology-driven solutions.",
    tags: ["Marketplace", "Digital Products", "Platform", "Commerce"],
  },

  iot: {
    title: "IoT Monitoring Platform",
    kind: "Project",
    category: "IoT",
    image: "projects/iot-monitoring.webp",
    description:
      "Internet of Things solutions connecting sensors, devices, monitoring systems, and digital dashboards.",
    tags: ["IoT", "ESP8266", "Sensors", "Dashboard"],
  },

  enterprise: {
    title: "Enterprise Digital Platform",
    kind: "Project",
    category: "Enterprise",
    image: "projects/erp.webp",
    description:
      "Integrated digital platform designed to connect business processes, applications, data, and enterprise services.",
    tags: ["Enterprise", "API", "Integration", "Analytics"],
  },
};
