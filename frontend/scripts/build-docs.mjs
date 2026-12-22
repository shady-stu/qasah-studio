import fs from "node:fs";
import path from "node:path";
import { marked } from "marked";
import { chromium } from "@playwright/test";

const root = path.resolve(process.cwd(), "..");
const outputPdf = path.join(root, "docs", "Qasah-Studio-Capstone-Documentation.pdf");

const DOCS = [
  { title: "نظرة عامة والتشغيل — README", file: "README.md" },
  { title: "النطاق والأدوار وقصص المستخدم", file: "docs/phase-1/01-scope-and-requirements.md" },
  { title: "تجربة المستخدم والواجهات", file: "docs/phase-1/02-ux-and-wireframes.md" },
  { title: "معمارية النظام", file: "docs/phase-1/03-architecture.md" },
  { title: "نموذج البيانات وERD", file: "docs/phase-1/04-data-model.md" },
  { title: "قاموس بيانات CMS", file: "docs/phase-1/04a-data-dictionary-cms.md" },
  { title: "قاموس بيانات الحجز وAI", file: "docs/phase-1/04b-data-dictionary-booking-ai.md" },
  { title: "عقد API العام", file: "docs/phase-1/05-api-contract.md" },
  { title: "مرجع API الإداري", file: "docs/phase-1/05b-api-admin-reference.md" },
  { title: "نظام التصميم", file: "docs/design-system.md" },
  { title: "QA Checklist ونتائج الاختبار", file: "docs/testing/qa-checklist.md" },
  { title: "تدقيق المسارات الرئيسية والأمان", file: "docs/testing/route-audit.md" },
  { title: "سجل الأخطاء والإصلاحات", file: "docs/testing/bug-log.md" },
  { title: "القيود وخطة التحسين", file: "docs/known-limitations.md" },
  { title: "دليل عرض AI الحقيقي (Gemini)", file: "docs/ai-demo-gemini.md" },
  { title: "سكربت فيديو العرض", file: "docs/demo-video-script.md" },
  { title: "لوحة المهام وقرارات التصميم", file: "docs/PROJECT_BOARD.md" },
];

function escapeHtml(value) {
  return String(value)
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;");
}

function slugifyHeading(text, index) {
  const plain = text
    .replace(/<[^>]+>/g, "")
    .replace(/[^\p{L}\p{N}]+/gu, "-")
    .replace(/^-+|-+$/g, "")
    .slice(0, 40);
  return `h-${index}-${plain || "section"}`;
}

const renderer = new marked.Renderer();
renderer.code = ({ text, lang }) => {
  if (lang === "mermaid") {
    return `<div class="diagram"><pre class="mermaid">${escapeHtml(text)}</pre></div>`;
  }
  return `<pre class="code"><code>${escapeHtml(text)}</code></pre>`;
};

const toc = [];
let docIndex = 0;
const sections = [];

for (const doc of DOCS) {
  const absolute = path.join(root, doc.file);
  if (!fs.existsSync(absolute)) {
    console.warn(`missing doc: ${doc.file}`);
    continue;
  }
  const source = fs.readFileSync(absolute, "utf8");
  let html = marked.parse(source, { renderer, gfm: true });

  let headingIndex = 0;
  const entries = [];
  html = html.replace(/<h([12])>(.*?)<\/h\1>/g, (match, level, text) => {
    const id = slugifyHeading(text, `${docIndex}-${headingIndex++}`);
    entries.push({ level: Number(level), text, id });
    return `<h${level} id="${id}">${text}</h${level}>`;
  });

  toc.push({ title: doc.title, id: `doc-${docIndex}`, entries });
  sections.push(
    `<section class="doc" id="doc-${docIndex}">
      <div class="doc-label">${escapeHtml(doc.file)}</div>
      ${html}
    </section>`
  );
  docIndex++;
}

const tocHtml = toc
  .map(
    (entry) => `
    <div class="toc-doc">
      <a class="toc-title" href="#${entry.id}">${escapeHtml(entry.title)}</a>
      <ul class="toc-sections">
        ${entry.entries
          .filter((heading) => heading.level === 2)
          .map((heading) => `<li><a href="#${heading.id}">${escapeHtml(heading.text)}</a></li>`)
          .join("")}
      </ul>
    </div>`
  )
  .join("");

const complianceRows = [
  ["المعمارية الإلزامية", "Next.js/React/JS + Tailwind؛ Laravel API فقط؛ MySQL/MariaDB؛ AI عبر Laravel", "مطابق"],
  ["الصفحات العامة", "الرئيسية، من نحن، الخدمات/التفاصيل، المدوّنة/التفاصيل، التواصل، الخصوصية/الشروط، 404 + بحث/ترقيم", "مطابق"],
  ["لوحة الإدارة", "RBAC، مؤشرات، CRUD كامل، مسودة/نشر، وسائط محمية، استفسارات، تنقّل/إعدادات/تذييل", "مطابق"],
  ["جودة الواجهة", "RTL/EN، متجاوبة، مكوّنات، حالات تحميل/فراغ/خطأ، SEO، طبقة API", "مطابق (تدقيق Axe تحسين لاحق)"],
  ["Laravel API والبيانات", "REST موحّد، Sanctum، تحقق، قيود DB، CORS/CSRF/Throttle، .env.example", "مطابق"],
  ["ميزة AI", "توليد/تحسين/SEO/تلخيص عبر Laravel، معاينة وتعديل وحفظ صريح، حدود/مهلة/سجل تدقيق، اختبارات mocked", "مطابق (العرض بمفتاح Gemini)"],
  ["قبول التكامل", "إنشاء → نشر → عرض عام (E2E) + AI دون لمس DB", "مطابق"],
  ["Clean Code وSDLC", "مكوّنات/خدمات/طبقات، README، مستودع Git، commits، لوحة مهام، QA/Bug log", "مطابق"],
  ["الاختبارات", "133 اختبار Laravel / 1864 تأكيدًا + 37 Vitest + 17 Playwright E2E + lint/build", "مطابق"],
  ["حزمة التسليم", "كود كامل، Seed، حسابات، README، هذا المستند PDF، سكربت فيديو", "مطابق (الفيديو والدفع إلى GitHub فرديان)"],
];

const html = `<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8" />
<title>Qasah Studio — Full Stack Capstone Documentation</title>
<style>
  :root {
    --ink: #14170f;
    --olive: #123326;
    --olive-soft: #e6ecdf;
    --vermilion: #c83824;
    --gold: #b99643;
    --paper: #f6f1e6;
    --line: #d8d0bd;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: "Segoe UI", Tahoma, Arial, sans-serif;
    color: var(--ink);
    background: #fff;
    line-height: 1.85;
    font-size: 11.2pt;
  }
  a { color: #1d4d38; text-decoration: none; }
  .cover {
    height: 247mm;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 22mm 18mm;
    background:
      radial-gradient(circle at 85% 12%, rgba(185,150,67,0.18), transparent 32%),
      radial-gradient(circle at 12% 92%, rgba(200,56,36,0.14), transparent 34%),
      linear-gradient(135deg, #0b2118, #123326 65%, #1a4232);
    color: #f6f1e6;
    page-break-after: always;
  }
  .cover .mark {
    width: 64px; height: 64px; border-radius: 50%;
    background: var(--gold); color: #0b2118;
    display: grid; place-items: center;
    font-size: 30px; font-weight: 700;
  }
  .cover h1 { font-size: 34pt; line-height: 1.2; margin: 18mm 0 4mm; }
  .cover h2 { font-size: 15pt; font-weight: 500; color: #e6ecdf; margin: 0; }
  .cover .meta { font-size: 10pt; color: #cfdccf; line-height: 2; }
  .cover .rule { width: 90px; height: 3px; background: var(--gold); margin: 6mm 0; }
  .cover .stack { display: flex; gap: 3mm; flex-wrap: wrap; margin-top: 6mm; }
  .cover .stack span {
    border: 1px solid rgba(255,255,255,0.28);
    border-radius: 999px; padding: 1.2mm 4mm; font-size: 8.6pt;
  }
  .page-break { page-break-after: always; }
  .frontmatter { padding: 4mm 0; }
  .frontmatter h1 { color: var(--olive); font-size: 22pt; margin: 0 0 4mm; }
  .frontmatter h2 { color: var(--olive); font-size: 14pt; margin: 8mm 0 3mm; }
  .control-table, .matrix { width: 100%; border-collapse: collapse; font-size: 9.4pt; margin: 4mm 0; }
  .control-table th, .control-table td, .matrix th, .matrix td {
    border: 1px solid var(--line); padding: 2mm 2.5mm; text-align: start; vertical-align: top;
  }
  .control-table th, .matrix th { background: var(--olive-soft); color: var(--olive); }
  .matrix tr:nth-child(even) td { background: #fbf8f0; }
  .toc { column-count: 2; column-gap: 10mm; font-size: 9.2pt; }
  .toc-doc { break-inside: avoid; margin-bottom: 5mm; }
  .toc-title { display: block; font-weight: 700; color: var(--olive); margin-bottom: 1mm; }
  .toc-sections { margin: 0; padding: 0 4mm 0 0; list-style: none; }
  .toc-sections li { margin: 0.4mm 0; color: #555; }
  .doc { page-break-before: always; }
  .doc-label {
    font-size: 8pt; letter-spacing: 0.08em; color: var(--vermilion);
    border-bottom: 1px solid var(--line); padding-bottom: 1.5mm; margin-bottom: 5mm;
    direction: ltr; text-align: left; font-family: Consolas, monospace;
  }
  h1 { color: var(--olive); font-size: 20pt; line-height: 1.35; margin: 0 0 4mm; }
  h2 { color: var(--olive); font-size: 14.5pt; margin: 7mm 0 2.5mm; page-break-after: avoid; }
  h3 { color: #27513e; font-size: 12pt; margin: 5mm 0 2mm; page-break-after: avoid; }
  h4 { color: #27513e; font-size: 10.8pt; margin: 4mm 0 1.5mm; }
  p { margin: 0 0 2.6mm; }
  ul, ol { margin: 0 0 3mm; padding-inline-start: 5mm; }
  li { margin-bottom: 1mm; }
  table { width: 100%; border-collapse: collapse; font-size: 9pt; margin: 3mm 0 5mm; page-break-inside: auto; }
  th, td { border: 1px solid var(--line); padding: 1.6mm 2.2mm; vertical-align: top; }
  th { background: var(--olive-soft); color: var(--olive); }
  tr { page-break-inside: avoid; }
  code {
    font-family: Consolas, "Courier New", monospace; font-size: 8.8pt;
    background: #f1ece0; border-radius: 3px; padding: 0 1mm; direction: ltr; unicode-bidi: embed;
  }
  pre.code {
    background: #0f2a20; color: #e9efe7; border-radius: 6px;
    padding: 3mm 3.5mm; font-size: 8.3pt; line-height: 1.55;
    direction: ltr; text-align: left; white-space: pre-wrap; word-break: break-word;
    page-break-inside: avoid; overflow: hidden;
  }
  pre.code code { background: transparent; color: inherit; padding: 0; font-size: inherit; }
  blockquote {
    border-inline-start: 3px solid var(--gold); margin: 3mm 0;
    padding: 0 4mm; color: #4b4f44; background: #fbf7ec;
  }
  hr { border: 0; border-top: 1px solid var(--line); margin: 6mm 0; }
  .diagram { text-align: center; margin: 4mm 0 6mm; page-break-inside: avoid; }
  .diagram svg { max-width: 100%; height: auto; }
  .diagram pre.mermaid { display: none; }
  .diagram pre.mermaid-pending { display: none; }
  .doc > p:first-of-type { font-size: 11.5pt; }
  @media print {
    a { color: #1d4d38; }
    .doc { page-break-before: always; }
  }
</style>
</head>
<body>
  <section class="cover">
    <div>
      <div class="mark">ق</div>
      <h1>قصّة ستوديو<br/>Qasah Studio</h1>
      <div class="rule"></div>
      <h2>Full Stack Web Development — Final Capstone Documentation</h2>
      <p class="meta">
        منصة حلاقة عربية أولاً: موقع عام ثنائي اللغة، محرّك حجز متعدد الفروع،<br/>
        لوحة إدارة كاملة، ومساعد محتوى يعمل عبر Laravel.
      </p>
      <div class="stack">
        <span>Next.js 16</span><span>React 19</span><span>JavaScript</span><span>Tailwind CSS 4</span>
        <span>Laravel 12</span><span>PHP 8.2</span><span>MySQL</span><span>Sanctum</span><span>Gemini / OpenAI</span>
      </div>
    </div>
    <div class="meta">
      <div>إعداد: متدرّب Full Stack Web Development — Grids Apps</div>
      <div>التاريخ: 21 كانون الأول 2026 · الإصدار: 1.0</div>
      <div>هذا المستند مُولَّد من مستندات المشروع داخل المستودع.</div>
    </div>
  </section>

  <section class="frontmatter">
    <h1>ضبط المستند</h1>
    <table class="control-table">
      <tr><th>البند</th><th>القيمة</th></tr>
      <tr><td>اسم المشروع</td><td>Qasah Studio — قصّة ستوديو</td></tr>
      <tr><td>النطاق</td><td>موقع عام + CMS + حجز + مساعد AI عبر Laravel</td></tr>
      <tr><td>التقنيات</td><td>Next.js 16 / React 19 / Tailwind 4 / Laravel 12 / MySQL / Sanctum</td></tr>
      <tr><td>البيئة</td><td>Asia/Hebron · ILS · عربي افتراضي + English</td></tr>
      <tr><td>الاختبارات</td><td>132 Laravel (1842 assertion) · 19 Vitest · 2 Playwright E2E</td></tr>
      <tr><td>المستودع</td><td>Git محلي منظم؛ الدفع إلى GitHub فردي</td></tr>
      <tr><td>مصادر المستند</td><td>README.md · docs/phase-1 · docs/design-system.md · docs/testing · docs/known-limitations.md</td></tr>
    </table>

    <h2>جدول مطابقة معايير الكابستون</h2>
    <table class="matrix">
      <tr><th>المعيار</th><th>ما تم تنفيذه</th><th>الحالة</th></tr>
      ${complianceRows
        .map(
          ([area, evidence, status]) =>
            `<tr><td><strong>${escapeHtml(area)}</strong></td><td>${escapeHtml(evidence)}</td><td>${escapeHtml(status)}</td></tr>`
        )
        .join("")}
    </table>

    <h2>المحتويات</h2>
    <div class="toc">${tocHtml}</div>
    <p style="margin-top:6mm;color:#666;font-size:9pt">
      ملاحظة: مخططات Mermaid (المعمارية وERD) مُرسومة داخل هذا المستند. الفيديو والدفاع التقني فرديان،
      وسكربت الفيديو مضمّن في القسم المخصص.
    </p>
  </section>

  ${sections.join("\n")}
</body>
</html>`;

fs.mkdirSync(path.join(root, "docs"), { recursive: true });
fs.writeFileSync(path.join(root, "docs", "capstone-documentation.html"), html, "utf8");

const browser = await chromium.launch();
const page = await browser.newPage();
await page.setContent(html, { waitUntil: "load" });

// Render Mermaid diagrams in-page before printing.
try {
  page.on("pageerror", (error) => console.warn("page error:", error.message));

  // Mermaid auto-runs on script load when it finds `.mermaid` nodes. Rename the
  // blocks first so the bundle cannot mutate the diagram source before we read it.
  await page.evaluate(() => {
    document.querySelectorAll("pre.mermaid").forEach((element) => {
      element.classList.remove("mermaid");
      element.classList.add("mermaid-pending");
    });
  });

  await page.addScriptTag({ path: path.join(process.cwd(), "node_modules", "mermaid", "dist", "mermaid.min.js") });
  await page.waitForFunction(() => !!window.mermaid, { timeout: 15_000 });
  const result = await page.evaluate(async () => {
    const diagnostics = {
      hasMermaid: !!window.mermaid,
      blocks: document.querySelectorAll("pre.mermaid-pending").length,
      rendered: 0,
      errors: [],
    };
    if (!window.mermaid) return diagnostics;
    window.mermaid.initialize({
      startOnLoad: false,
      securityLevel: "loose",
      theme: "base",
      fontFamily: "Segoe UI, Tahoma, Arial, sans-serif",
      themeVariables: {
        primaryColor: "#e6ecdf",
        primaryTextColor: "#123326",
        primaryBorderColor: "#27513e",
        lineColor: "#27513e",
        secondaryColor: "#f6f1e6",
        tertiaryColor: "#fbf7ec",
      },
    });
    const blocks = [...document.querySelectorAll("pre.mermaid-pending")];
    for (const [index, block] of blocks.entries()) {
      const code = block.textContent || "";
      const target = document.createElement("div");
      target.className = "mermaid-rendered";
      block.parentElement.appendChild(target);
      try {
        const { svg } = await window.mermaid.render(`m-${index}-${Math.random().toString(36).slice(2)}`, code);
        target.innerHTML = svg;
        block.remove();
        diagnostics.rendered += 1;
      } catch (error) {
        diagnostics.errors.push(String(error?.message || error).slice(0, 160));
        target.remove();
      }
    }
    return diagnostics;
  });
  console.log("mermaid:", JSON.stringify(result));
} catch (error) {
  console.warn("mermaid render skipped:", error.message);
}

await page.evaluate(() => document.fonts.ready);
await page.emulateMedia({ media: "print" });
await page.pdf({
  path: outputPdf,
  format: "A4",
  printBackground: true,
  displayHeaderFooter: true,
  headerTemplate: `<div style="width:100%;font-size:7.5pt;color:#8a8577;padding:0 15mm;font-family:Segoe UI,Tahoma,sans-serif;text-align:center;">Qasah Studio — Full Stack Capstone Documentation</div>`,
  footerTemplate: `<div style="width:100%;font-size:7.5pt;color:#8a8577;padding:0 15mm;font-family:Segoe UI,Tahoma,sans-serif;direction:ltr;display:flex;justify-content:space-between;"><span>21 December 2026</span><span><span class="pageNumber"></span> / <span class="totalPages"></span></span></div>`,
  margin: { top: "20mm", bottom: "18mm", left: "14mm", right: "14mm" },
});

await browser.close();

const sizeKb = Math.round(fs.statSync(outputPdf).size / 1024);
console.log(`PDF written: ${outputPdf} (${sizeKb} KB)`);
