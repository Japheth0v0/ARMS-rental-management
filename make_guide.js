const {
  Document, Packer, Paragraph, TextRun, Table, TableRow, TableCell,
  HeadingLevel, AlignmentType, BorderStyle, WidthType, ShadingType,
  LevelFormat, Footer, Header, PageBreak, SimpleField
} = require('docx');
const fs = require('fs');

// ── Helpers ────────────────────────────────────────────────────
const border = { style: BorderStyle.SINGLE, size: 1, color: 'CCCCCC' };
const borders = { top: border, bottom: border, left: border, right: border };
const headerBorder = { style: BorderStyle.SINGLE, size: 1, color: '1A3A5C' };
const headerBorders = { top: headerBorder, bottom: headerBorder, left: headerBorder, right: headerBorder };

function h1(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_1,
    children: [new TextRun({ text, bold: true, size: 32, font: 'Arial', color: '1A3A5C' })],
    spacing: { before: 360, after: 200 },
  });
}
function h2(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_2,
    children: [new TextRun({ text, bold: true, size: 26, font: 'Arial', color: '2E75B6' })],
    spacing: { before: 280, after: 160 },
  });
}
function h3(text) {
  return new Paragraph({
    heading: HeadingLevel.HEADING_3,
    children: [new TextRun({ text, bold: true, size: 24, font: 'Arial', color: '1F5C99' })],
    spacing: { before: 200, after: 120 },
  });
}
function p(text, opts = {}) {
  return new Paragraph({
    children: [new TextRun({ text, size: 22, font: 'Arial', ...opts })],
    spacing: { after: 120 },
  });
}
function bullet(text, level = 0) {
  return new Paragraph({
    numbering: { reference: 'bullets', level },
    children: [new TextRun({ text, size: 22, font: 'Arial' })],
    spacing: { after: 80 },
  });
}
function numbered(text, level = 0) {
  return new Paragraph({
    numbering: { reference: 'numbers', level },
    children: [new TextRun({ text, size: 22, font: 'Arial' })],
    spacing: { after: 100 },
  });
}
function code(text) {
  return new Paragraph({
    children: [new TextRun({ text, size: 20, font: 'Courier New', color: '333333' })],
    spacing: { after: 60 },
    shading: { fill: 'F0F4F8', type: ShadingType.CLEAR },
    indent: { left: 360 },
    border: { left: { style: BorderStyle.SINGLE, size: 6, color: '2E75B6', space: 0 } },
  });
}
function note(text) {
  return new Paragraph({
    children: [
      new TextRun({ text: 'NOTE: ', bold: true, size: 20, font: 'Arial', color: '2E75B6' }),
      new TextRun({ text, size: 20, font: 'Arial', color: '555555', italics: true }),
    ],
    spacing: { after: 100 },
    indent: { left: 360 },
  });
}
function divider() {
  return new Paragraph({
    children: [new TextRun('')],
    border: { bottom: { style: BorderStyle.SINGLE, size: 4, color: 'DDDDDD', space: 1 } },
    spacing: { before: 200, after: 200 },
  });
}
function blankLine() {
  return new Paragraph({ children: [new TextRun('')], spacing: { after: 80 } });
}

function twoColTable(rows) {
  return new Table({
    width: { size: 9360, type: WidthType.DXA },
    columnWidths: [3200, 6160],
    rows: rows.map(([label, value, isHeader]) =>
      new TableRow({
        children: [
          new TableCell({
            borders: isHeader ? headerBorders : borders,
            width: { size: 3200, type: WidthType.DXA },
            margins: { top: 80, bottom: 80, left: 120, right: 120 },
            shading: { fill: isHeader ? '1A3A5C' : 'F5F8FA', type: ShadingType.CLEAR },
            children: [new Paragraph({ children: [new TextRun({ text: label, size: 20, font: 'Arial', bold: isHeader, color: isHeader ? 'FFFFFF' : '333333' })] })],
          }),
          new TableCell({
            borders: isHeader ? headerBorders : borders,
            width: { size: 6160, type: WidthType.DXA },
            margins: { top: 80, bottom: 80, left: 120, right: 120 },
            shading: { fill: isHeader ? '2E75B6' : 'FFFFFF', type: ShadingType.CLEAR },
            children: [new Paragraph({ children: [new TextRun({ text: value, size: 20, font: 'Arial', bold: isHeader, color: isHeader ? 'FFFFFF' : '1A1A2E' })] })],
          }),
        ],
      })
    ),
  });
}

function credentialTable(rows) {
  return new Table({
    width: { size: 9360, type: WidthType.DXA },
    columnWidths: [2400, 3480, 2040, 1440],
    rows: [
      new TableRow({
        children: ['Role','Email','Password','Access Level'].map(h =>
          new TableCell({
            borders: headerBorders,
            shading: { fill: '1A3A5C', type: ShadingType.CLEAR },
            margins: { top: 80, bottom: 80, left: 120, right: 120 },
            children: [new Paragraph({ children: [new TextRun({ text: h, bold: true, size: 20, font: 'Arial', color: 'FFFFFF' })] })],
          })
        ),
      }),
      ...rows.map(([role, email, pwd, access]) =>
        new TableRow({
          children: [role, email, pwd, access].map((v, i) =>
            new TableCell({
              borders,
              shading: { fill: i === 0 ? 'EBF3FB' : 'FFFFFF', type: ShadingType.CLEAR },
              margins: { top: 80, bottom: 80, left: 120, right: 120 },
              children: [new Paragraph({ children: [new TextRun({ text: v, size: 20, font: i === 1 || i === 2 ? 'Courier New' : 'Arial', bold: i === 0, color: '1A1A2E' })] })],
            })
          ),
        })
      ),
    ],
  });
}

// ── Document ───────────────────────────────────────────────────
const doc = new Document({
  numbering: {
    config: [
      {
        reference: 'bullets',
        levels: [
          { level: 0, format: LevelFormat.BULLET, text: '\u2022', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 360 } } } },
          { level: 1, format: LevelFormat.BULLET, text: '\u25E6', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 1080, hanging: 360 } } } },
        ],
      },
      {
        reference: 'numbers',
        levels: [
          { level: 0, format: LevelFormat.DECIMAL, text: '%1.', alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 360 } } } },
        ],
      },
    ],
  },
  styles: {
    default: { document: { run: { font: 'Arial', size: 22 } } },
    paragraphStyles: [
      { id: 'Heading1', name: 'Heading 1', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { size: 32, bold: true, font: 'Arial' }, paragraph: { spacing: { before: 360, after: 200 }, outlineLevel: 0 } },
      { id: 'Heading2', name: 'Heading 2', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { size: 26, bold: true, font: 'Arial' }, paragraph: { spacing: { before: 280, after: 160 }, outlineLevel: 1 } },
      { id: 'Heading3', name: 'Heading 3', basedOn: 'Normal', next: 'Normal', quickFormat: true, run: { size: 24, bold: true, font: 'Arial' }, paragraph: { spacing: { before: 200, after: 120 }, outlineLevel: 2 } },
    ],
  },
  sections: [
    {
      properties: {
        page: { size: { width: 12240, height: 15840 }, margin: { top: 1440, right: 1440, bottom: 1440, left: 1440 } },
      },
      headers: {
        default: new Header({
          children: [
            new Paragraph({
              children: [
                new TextRun({ text: 'ARMS v3 — Implementation Guide', size: 18, font: 'Arial', color: '888888' }),
                new TextRun({ text: '\t\t', size: 18 }),
                new TextRun({ text: 'Automated Rental Management System', size: 18, font: 'Arial', color: '888888', italics: true }),
              ],
              border: { bottom: { style: BorderStyle.SINGLE, size: 4, color: '2E75B6', space: 1 } },
            }),
          ],
        }),
      },
      footers: {
        default: new Footer({
          children: [
            new Paragraph({
              children: [
                new TextRun({ text: 'ARMS v3 · Kenya  ', size: 16, font: 'Arial', color: 'AAAAAA' }),
                new TextRun({ text: '\tPage ', size: 16, font: 'Arial', color: 'AAAAAA' }),
                new SimpleField('PAGE', { size: 16, font: 'Arial', color: 'AAAAAA' }),
              ],
              border: { top: { style: BorderStyle.SINGLE, size: 4, color: 'DDDDDD', space: 1 } },
            }),
          ],
        }),
      },
      children: [

        // ── Cover ─────────────────────────────────────────────
        new Paragraph({
          children: [new TextRun({ text: 'ARMS v3', size: 72, bold: true, font: 'Arial', color: '1A3A5C' })],
          alignment: AlignmentType.CENTER,
          spacing: { before: 1440, after: 240 },
        }),
        new Paragraph({
          children: [new TextRun({ text: 'Automated Rental Management System', size: 32, font: 'Arial', color: '2E75B6' })],
          alignment: AlignmentType.CENTER,
          spacing: { after: 200 },
        }),
        new Paragraph({
          children: [new TextRun({ text: 'Complete Implementation & Setup Guide', size: 24, font: 'Arial', color: '888888', italics: true })],
          alignment: AlignmentType.CENTER,
          spacing: { after: 600 },
        }),
        new Paragraph({
          children: [new TextRun({ text: 'Stack: Laravel 11 (PHP) + Vue 3 + Vite + Tailwind CSS + MySQL', size: 22, font: 'Arial', color: '555555' })],
          alignment: AlignmentType.CENTER,
          spacing: { after: 1440 },
        }),
        new Paragraph({
          children: [new PageBreak()],
        }),

        // ── 1. Requirements ───────────────────────────────────
        h1('1. System Requirements'),
        p('Before you begin, make sure the following software is installed on your computer.'),
        blankLine(),
        h2('1.1 Required Software'),
        twoColTable([
          ['Software', 'Minimum Version', true],
          ['PHP', '8.2 or higher'],
          ['Composer', '2.x (PHP package manager)'],
          ['Node.js', '18.x or higher'],
          ['npm', '9.x (comes with Node.js)'],
          ['MySQL', '8.0 or higher'],
          ['Git', 'Any recent version'],
        ]),
        blankLine(),
        h2('1.2 Recommended Tools'),
        bullet('VS Code — code editor (free at code.visualstudio.com)'),
        bullet('TablePlus or phpMyAdmin — to view your database'),
        bullet('Postman — to test API endpoints (optional)'),
        note('If you are on Windows, install Git Bash or use WSL (Windows Subsystem for Linux) for running commands.'),
        divider(),

        // ── 2. Project Structure ──────────────────────────────
        h1('2. Project Structure'),
        p('The ARMS_v3_Complete.zip file contains two main folders:'),
        blankLine(),
        twoColTable([
          ['Folder', 'Purpose', true],
          ['arms3/backend/', 'Laravel 11 PHP API — handles all data, logic, and authentication'],
          ['arms3/frontend/', 'Vue 3 app — the browser interface that users see and interact with'],
          ['arms3/database/', 'SQL schema file — use this to create your database manually'],
        ]),
        blankLine(),
        note('The backend and frontend are completely separate. The backend runs on one port (8000) and the frontend on another (5173). They communicate via the API.'),
        divider(),

        // ── 3. Database Setup ─────────────────────────────────
        h1('3. Database Setup'),
        h2('3.1 Create the Database'),
        p('Open MySQL (using phpMyAdmin, TablePlus, or the MySQL command line) and run:'),
        code('CREATE DATABASE arms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'),
        blankLine(),
        h2('3.2 Option A — Using Laravel Migrations (Recommended)'),
        p('This is the easiest approach. Skip to Section 4 to set up the backend first, then come back and run:'),
        code('php artisan migrate --seed'),
        p('This creates all tables and inserts demo data automatically.'),
        blankLine(),
        h2('3.3 Option B — Using the SQL File Directly'),
        p('If you prefer to set up the database manually:'),
        numbered('Open phpMyAdmin or TablePlus'),
        numbered('Select your arms_db database'),
        numbered('Click "Import" or "Run SQL"'),
        numbered('Select the file: arms3/database/arms_database.sql'),
        numbered('Click Execute/Go'),
        note('The SQL file already includes demo data (demo landlord, caretaker, apartment, units).'),
        divider(),

        // ── 4. Backend Setup ──────────────────────────────────
        h1('4. Backend Setup (Laravel)'),
        h2('4.1 Navigate to the Backend Folder'),
        code('cd arms3/backend'),
        blankLine(),
        h2('4.2 Install PHP Dependencies'),
        p('Run this command to download all required PHP packages:'),
        code('composer install'),
        p('This may take a few minutes. You will see packages being downloaded.'),
        blankLine(),
        h2('4.3 Create the Environment File'),
        p('Copy the example environment file:'),
        code('cp .env.example .env'),
        p('On Windows Command Prompt use:'),
        code('copy .env.example .env'),
        blankLine(),
        h2('4.4 Edit the .env File'),
        p('Open the .env file in VS Code and update these lines with your MySQL credentials:'),
        code('DB_CONNECTION=mysql'),
        code('DB_HOST=127.0.0.1'),
        code('DB_PORT=3306'),
        code('DB_DATABASE=arms_db'),
        code('DB_USERNAME=root'),
        code('DB_PASSWORD=your_mysql_password'),
        blankLine(),
        p('Also set the app URL:'),
        code('APP_URL=http://localhost:8000'),
        note('If your MySQL username is not "root" or you have a password, update DB_USERNAME and DB_PASSWORD accordingly. Many local installations have no password, so leave DB_PASSWORD blank.'),
        blankLine(),
        h2('4.5 Generate the Application Key'),
        p('This creates a unique security key for your app:'),
        code('php artisan key:generate'),
        blankLine(),
        h2('4.6 Run Database Migrations and Seed'),
        p('This creates all the tables and inserts demo data:'),
        code('php artisan migrate --seed'),
        p('You should see each migration being run, followed by the seeder. Expected output:'),
        code('Running migrations...'),
        code('  2024_01_01_000001_create_users_table ........... DONE'),
        code('  2024_01_01_000002_create_property_tables ....... DONE'),
        code('  2024_01_01_000003_create_tenant_financial_tables DONE'),
        code('  2024_01_01_000004_create_operational_tables .... DONE'),
        code('Seeding: DatabaseSeeder'),
        code('Database seeding completed successfully.'),
        blankLine(),
        h2('4.7 Set Storage Permissions (Mac/Linux only)'),
        code('chmod -R 775 storage bootstrap/cache'),
        code('php artisan storage:link'),
        blankLine(),
        h2('4.8 Start the Backend Server'),
        code('php artisan serve'),
        p('You should see:'),
        code('INFO  Server running on [http://127.0.0.1:8000].'),
        note('Keep this terminal window open. The backend must be running when you use the app.'),
        divider(),

        // ── 5. Frontend Setup ─────────────────────────────────
        h1('5. Frontend Setup (Vue 3)'),
        h2('5.1 Open a New Terminal Window'),
        p('Keep the backend terminal running and open a second terminal window.'),
        blankLine(),
        h2('5.2 Navigate to the Frontend Folder'),
        code('cd arms3/frontend'),
        blankLine(),
        h2('5.3 Install JavaScript Dependencies'),
        code('npm install'),
        p('This downloads all required JavaScript packages. May take a minute or two.'),
        blankLine(),
        h2('5.4 Create the Frontend Environment File'),
        p('Create a file named .env in the arms3/frontend folder with this content:'),
        code('VITE_API_URL=http://localhost:8000/api'),
        note('This tells the Vue app where your Laravel API is running.'),
        blankLine(),
        h2('5.5 Start the Frontend Development Server'),
        code('npm run dev'),
        p('You should see:'),
        code('VITE v5.x ready in xxx ms'),
        code(''),
        code('  Local:   http://localhost:5173/'),
        code('  Network: use --host to expose'),
        divider(),

        // ── 6. Accessing the System ───────────────────────────
        h1('6. Accessing the System'),
        p('Open your browser and go to:'),
        new Paragraph({
          children: [new TextRun({ text: 'http://localhost:5173', size: 28, bold: true, font: 'Courier New', color: '2E75B6' })],
          alignment: AlignmentType.CENTER,
          spacing: { before: 160, after: 200 },
        }),
        p('You will see the ARMS login page with a two-panel design. The right side has clickable demo accounts.'),
        blankLine(),
        h2('6.1 Demo Login Credentials'),
        credentialTable([
          ['Super Admin', 'admin@arms.co.ke', 'admin1234', 'Full system control'],
          ['Landlord', 'james@arms.co.ke', 'password', 'Own apartments only'],
          ['Caretaker', 'peter@arms.co.ke', 'password', 'Assigned apartment only'],
        ]),
        blankLine(),
        note('Click any demo account row on the login page to auto-fill the credentials, then click Sign In.'),
        divider(),

        // ── 7. Role Walkthrough ───────────────────────────────
        h1('7. Role-by-Role Walkthrough'),
        h2('7.1 Super Admin'),
        p('Log in as admin@arms.co.ke. You will see the Landlord Management screen.'),
        bullet('View system-wide stats (total landlords, apartments, tenants)'),
        bullet('Create new landlord accounts using the "+ Create Landlord" button'),
        bullet('Edit landlord details (name, email, phone, password)'),
        bullet('Deactivate a landlord — they will not be able to log in'),
        note('The Super Admin does not see apartments or tenants directly. They only manage who has landlord access.'),
        blankLine(),
        h2('7.2 Landlord'),
        p('Log in as james@arms.co.ke. You will see the full landlord dashboard.'),
        blankLine(),
        h3('Apartments'),
        bullet('Go to Apartments to see Sunrise Apartments (demo data)'),
        bullet('Click Manage to open the apartment detail page'),
        bullet('Add Unit Types (e.g. Bedsitter KSh 9,000 / 1 Bedroom KSh 16,500)'),
        bullet('Add Units (unit number, floor, water meter)'),
        bullet('Assign a caretaker to the apartment'),
        bullet('Use the Sell button to mark an apartment as sold — data is preserved'),
        blankLine(),
        h3('Tenants'),
        bullet('Go to Tenants and click "+ Add Tenant"'),
        bullet('Select a vacant unit — rent is auto-filled from the unit type'),
        bullet('Fill in the tenant details and move-in date'),
        bullet('Security deposit is automatically set to 1 month rent'),
        blankLine(),
        h3('Payments'),
        bullet('Go to Payments and click "+ Record Payment"'),
        bullet('Select the tenant, payment type, and mode (M-Pesa / Cash / Bank Transfer)'),
        bullet('M-Pesa and Bank Transfer require a reference number'),
        bullet('Click the PDF Receipt button on any row to print a printable receipt'),
        blankLine(),
        h3('Reports'),
        bullet('Go to Reports and select a period (e.g. 2025-07)'),
        bullet('Rent Collection — shows who has paid and who has not'),
        bullet('Defaulters — shows only tenants with outstanding balances'),
        bullet('Occupancy — shows how many units are occupied per apartment'),
        bullet('Financial Summary — total income by category and payment mode'),
        bullet('Click "Download PDF" to print any report'),
        blankLine(),
        h2('7.3 Caretaker'),
        p('Log in as peter@arms.co.ke. The sidebar shows "My Apartment" instead of "Apartments".'),
        bullet('The caretaker only sees data for apartments assigned to them by the landlord'),
        bullet('Can record payments, water readings, maintenance requests, and inspections'),
        bullet('Cannot see reports or manage caretakers'),
        bullet('The assigned apartment name is shown at the bottom of the sidebar'),
        divider(),

        // ── 8. Key Business Rules ─────────────────────────────
        h1('8. Key Business Rules'),
        twoColTable([
          ['Rule', 'Details', true],
          ['Rent Due Date', '5th of every month'],
          ['Late Penalty', 'KSh 500 per day from 6th onwards (auto-calculated)'],
          ['Security Deposit', '1 month rent (auto-set from unit type when tenant is added)'],
          ['Service Charge', 'KSh 200/month (garbage collection)'],
          ['Water Billing', 'Current reading minus previous reading multiplied by rate per m3'],
          ['Receipt Format', 'RCPT-YYYY-NNNNN (e.g. RCPT-2025-00001)'],
          ['Electricity', 'Not in system — tenants use prepaid tokens independently'],
          ['Payment Modes', 'M-Pesa (requires reference), Cash (N/A auto), Bank Transfer (requires reference)'],
        ]),
        divider(),

        // ── 9. Water Billing ──────────────────────────────────
        h1('9. Water Billing — Step by Step'),
        p('Water billing is done monthly. Here is how it works:'),
        blankLine(),
        numbered('Go to Water Billing in the sidebar'),
        numbered('Click "+ Record Reading"'),
        numbered('Select the unit from the dropdown — the previous reading is shown automatically'),
        numbered('Enter the current meter reading'),
        numbered('Select the period (e.g. 2025-07) and reading date'),
        numbered('The system calculates: Units Used = Current - Previous'),
        numbered('Bill = Units Used x Water Rate (set per apartment)'),
        numbered('Click Record Reading to save'),
        blankLine(),
        note('The previous reading is automatically updated in the database after saving. Next month it becomes the starting point.'),
        divider(),

        // ── 10. Inspections ───────────────────────────────────
        h1('10. Inspections'),
        p('Inspections are done at check-in (when a tenant moves in) and check-out (when they leave).'),
        blankLine(),
        h2('Check-In Inspection'),
        numbered('Go to Inspections and click "+ New Inspection"'),
        numbered('Select the unit and the tenant'),
        numbered('Set Type to Check In'),
        numbered('Rate the condition of each part of the unit (Good / Fair / Damaged)'),
        numbered('Add any notes and save'),
        blankLine(),
        h2('Check-Out Inspection'),
        numbered('Select Type as Check Out'),
        numbered('Note any damaged items and set the Repair Cost'),
        numbered('Save — the system will automatically calculate the deposit refund:'),
        bullet('Full refund if no damage'),
        bullet('Partial refund if repair cost is less than deposit'),
        bullet('No refund if repair cost equals or exceeds deposit'),
        note('A notification is sent to the landlord when a checkout inspection is completed.'),
        divider(),

        // ── 11. Troubleshooting ───────────────────────────────
        h1('11. Troubleshooting'),
        h2('Problem: composer install fails'),
        p('Make sure PHP 8.2+ is installed. Check with:'),
        code('php --version'),
        p('If the version is below 8.2, download the latest PHP from php.net.'),
        blankLine(),
        h2('Problem: npm install fails'),
        p('Make sure Node.js 18+ is installed. Check with:'),
        code('node --version'),
        p('Download from nodejs.org if needed.'),
        blankLine(),
        h2('Problem: Database connection error'),
        p('Check your .env file. Verify:'),
        bullet('DB_DATABASE=arms_db exists in MySQL'),
        bullet('DB_USERNAME and DB_PASSWORD are correct'),
        bullet('MySQL service is running (check Task Manager on Windows or run: sudo service mysql start on Linux)'),
        blankLine(),
        h2('Problem: Login fails (401 error)'),
        p('The backend server must be running. Check that the terminal running php artisan serve is still active. Also confirm that your frontend .env has:'),
        code('VITE_API_URL=http://localhost:8000/api'),
        blankLine(),
        h2('Problem: CORS error in browser'),
        p('Open arms3/backend/config/cors.php and ensure allowed_origins includes http://localhost:5173. It should already be set correctly.'),
        blankLine(),
        h2('Problem: php artisan migrate fails'),
        p('If you see "Base table already exists" errors, the database may already have tables. Run:'),
        code('php artisan migrate:fresh --seed'),
        p('WARNING: This drops all tables and re-creates them. Only use this on a fresh installation.'),
        divider(),

        // ── 12. Running in Production ─────────────────────────
        h1('12. Running for Presentation / Demo'),
        p('For your panel presentation, follow these steps to ensure everything runs smoothly:'),
        blankLine(),
        h2('Step 1 — Start the Backend'),
        code('cd arms3/backend'),
        code('php artisan serve'),
        blankLine(),
        h2('Step 2 — Start the Frontend (new terminal window)'),
        code('cd arms3/frontend'),
        code('npm run dev'),
        blankLine(),
        h2('Step 3 — Open the Browser'),
        code('http://localhost:5173'),
        blankLine(),
        h2('Suggested Demo Flow for Panel'),
        numbered('Log in as Super Admin — show the landlord management screen'),
        numbered('Log in as Landlord — show the dashboard with stats'),
        numbered('Navigate to Apartments — show unit types and pricing'),
        numbered('Navigate to Tenants — show an active tenant'),
        numbered('Go to Payments — record a sample payment'),
        numbered('Click PDF Receipt — print the receipt'),
        numbered('Go to Reports — show Rent Collection report'),
        numbered('Click Download PDF — show the printable report'),
        numbered('Log out and log in as Caretaker — show restricted view'),
        blankLine(),
        note('Have the demo data already populated before your presentation. You can re-seed with: php artisan migrate:fresh --seed'),
        divider(),

        // ── 13. Quick Command Reference ───────────────────────
        h1('13. Quick Command Reference'),
        blankLine(),
        twoColTable([
          ['Command', 'What it does', true],
          ['composer install', 'Install PHP packages'],
          ['php artisan key:generate', 'Generate app security key'],
          ['php artisan migrate --seed', 'Create tables and add demo data'],
          ['php artisan migrate:fresh --seed', 'Drop all tables, recreate, and seed'],
          ['php artisan serve', 'Start Laravel backend on port 8000'],
          ['php artisan config:clear', 'Clear cached configuration'],
          ['php artisan cache:clear', 'Clear application cache'],
          ['npm install', 'Install JavaScript packages'],
          ['npm run dev', 'Start Vue frontend on port 5173'],
          ['npm run build', 'Build frontend for production'],
        ]),
        divider(),

        // ── Final note ────────────────────────────────────────
        new Paragraph({
          children: [
            new TextRun({ text: 'ARMS v3 — Built with Laravel 11 + Vue 3 + MySQL · Kenya', size: 18, font: 'Arial', color: 'AAAAAA', italics: true }),
          ],
          alignment: AlignmentType.CENTER,
          spacing: { before: 480, after: 0 },
        }),
      ],
    },
  ],
});

Packer.toBuffer(doc).then(buf => {
  fs.writeFileSync('/mnt/user-data/outputs/ARMS_v3_Implementation_Guide.docx', buf);
  console.log('Done.');
});
