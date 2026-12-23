<?php
declare(strict_types=1);

/**
 * Web routes: short, clean URLs for the pages of the system.
 *
 *   http://localhost/isisa/Login   ->   app/auth/Login/Login.php
 *
 * How to add a page: add ONE entry below. The key is the URL path.
 * (URLs are not case sensitive: /Login and /login both work.)
 *
 *   'name'    Short name used to build links:  routeUrl('login')
 *   'file'    The PHP page, relative to the project folder.
 *             It must be inside "app/" (login pages) or "MyModules/" (system modules).
 *   'guard'   Who may open it (optional): guest | auth | role:ADMIN,SUPERADMIN | public
 *   'methods' Allowed HTTP methods (optional). Default: GET, POST, HEAD
 *   'handler' A function to run instead of a file (optional)
 *
 * The router that reads this list is core/helpers/routeHelpers.php,
 * and .htaccess sends every unknown URL to index.php.
 */
return [

    // "/" decides where to go: dashboard if logged in, login page if not
    '/' => [
        'name'    => 'home',
        'handler' => static function (): void {
            redirect(routeUrl(isLoggedIn() ? 'dashboard' : 'login'));
        },
    ],

    // Landing page (file in MyModules/Home): open to everyone, logged in or not
    '/Home' => [
        'name'  => 'home-page',
        'file'  => 'MyModules/Home/Home.php',
        'guard' => 'public',
    ],

    // --- Authentication pages (only for visitors who are NOT logged in) ---
    '/Login' => [
        'name'  => 'login',
        'file'  => 'app/auth/Login/Login.php',
        'guard' => 'guest',
    ],
    '/Register' => [
        'name'  => 'register',
        'file'  => 'app/auth/Register/Register.php',
        'guard' => 'guest',
    ],
    '/Forgot-Password' => [
        'name'  => 'forgot-password',
        'file'  => 'app/auth/Forgot-Password/Forgot-Password.php',
        'guard' => 'guest',
    ],

    '/Reset-Password' => [
        'name'  => 'reset-password',
        'file'  => 'app/auth/Reset-Password/Reset-Password.php',
        'guard' => 'guest',
    ],

    // --- Logout: no page, only an action. POST only (never a link), logged-in users only. ---
    // The "Log Keluar" button in src/layout/header.php posts a form here (with the CSRF token).
    '/Logout' => [
        'name'    => 'logout',
        'methods' => ['POST'],
        'guard'   => 'auth',
        'handler' => static function (): void {
            require_once APP_PATH . '/auth/Logout/LogoutController.php';
            handleLogout();
        },
    ],

    // --- Screen lock page (for logged-in users). Opened from "Kunci Skrin" in src/layout/header.php ---
    '/Lock-Screen' => [
        'name'  => 'lock-screen',
        'file'  => 'app/auth/Screen-Lock/Screen-Lock.php',
        'guard' => 'auth',
    ],

    // --- Guide: shows README.md as a page (files in MyModules/Guide) ---
    '/Guide' => [
        'name'  => 'guide',
        'file'  => 'MyModules/Guide/Guide.php',
        'guard' => 'auth',
    ],

    // --- Components-UI (UI templates, files in MyModules/Components-UI) ---
    // These pages need a login ('guard' => 'auth'). A visitor who is not logged in is sent to /Login.
    // The "file" path must use the real upper/lower case of the folders (Linux cares about it).
    '/Components-UI/Main-Components' => [
        'name'  => 'components-main',
        'file'  => 'MyModules/Components-UI/Main-Components/Main.php',
        'guard' => 'auth',
    ],
    '/Components-UI/Basic' => [
        'name'  => 'components-basic',
        'file'  => 'MyModules/Components-UI/Basic/Basic.php',
        'guard' => 'auth',
    ],
    '/Components-UI/Form' => [
        'name'  => 'components-form',
        'file'  => 'MyModules/Components-UI/Form/Form.php',
        'guard' => 'auth',
    ],
    '/Components-UI/Tables' => [
        'name'  => 'components-tables',
        'file'  => 'MyModules/Components-UI/Tables/Tables.php',
        'guard' => 'auth',
    ],
    '/Components-UI/Cards' => [
        'name'  => 'components-cards',
        'file'  => 'MyModules/Components-UI/Cards/Cards.php',
        'guard' => 'auth',
    ],
    '/Components-UI/Charts' => [
        'name'  => 'components-charts',
        'file'  => 'MyModules/Components-UI/Charts/Charts.php',
        'guard' => 'auth',
    ],
    '/Components-UI/Alerts' => [
        'name'  => 'components-alerts',
        'file'  => 'MyModules/Components-UI/Alerts/Alerts.php',
        'guard' => 'auth',
    ],
    '/Components-UI/Toastr' => [
        'name'  => 'components-toastr',
        'file'  => 'MyModules/Components-UI/Toastr/Toastr.php',
        'guard' => 'auth',
    ],

    // --- Dashboard sub pages (files in MyModules/Dashboard) ---
    '/Dashboard/Excecutive' => [
        'name'  => 'dashboard-executive',
        'file'  => 'MyModules/Dashboard/Excecutive/Excecutive.php',
        'guard' => 'auth',
    ],
    '/Dashboard/KPI-Analytic' => [
        'name'  => 'dashboard-kpi',
        'file'  => 'MyModules/Dashboard/KPI-Analytic/KPI-Analytic.php',
        'guard' => 'auth',
    ],
    '/Dashboard/Operation-Data' => [
        'name'  => 'dashboard-operation',
        'file'  => 'MyModules/Dashboard/Operation-Data/Operation-Data.php',
        'guard' => 'auth',
    ],
    '/Dashboard/Program-Activity' => [
        'name'  => 'dashboard-program',
        'file'  => 'MyModules/Dashboard/Program-Activity/Program-Activity.php',
        'guard' => 'auth',
    ],
    '/Broadcast/Program-Activity/List' => [
        'name'  => 'broadcast-program',
        'file'  => 'MyModules/Broadcast/Program-Activity/List/List.php',
        'guard' => 'auth',
    ],
    '/Broadcast/Program-Activity/View-Program' => [
        'name'  => 'broadcast-program-view',
        'file'  => 'MyModules/Broadcast/Program-Activity/View-Program/View-Program.php',
        'guard' => 'auth',
    ],
    '/Broadcast/Program-Activity/Edit' => [
        'name'  => 'broadcast-program-edit',
        'file'  => 'MyModules/Broadcast/Program-Activity/Edit/Edit.php',
        'guard' => 'auth',
    ],
    // Show a Bahagian B photo (files are in storage/, which the browser cannot open directly).
    // Only who may see the program (checked in editProgramPhoto()).
    '/Broadcast/Program-Activity/Photo' => [
        'name'    => 'broadcast-program-photo',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Broadcast/Program-Activity/Edit/EditController.php';
            editProgramPhoto();
        },
    ],
    '/Broadcast/Program-Activity/History-Log' => [
        'name'  => 'broadcast-program-history',
        'file'  => 'MyModules/Broadcast/Program-Activity/History-Log/History-Log.php',
        'guard' => 'auth',
    ],
    '/Broadcast/Program-Activity/New' => [
        'name'  => 'broadcast-program-new',
        'file'  => 'MyModules/Broadcast/Program-Activity/New/New.php',
        'guard' => 'auth',
    ],
    '/Broadcast/Program-Activity/Public-Holiday' => [
        'name'  => 'broadcast-program-holiday',
        'file'  => 'MyModules/Broadcast/Program-Activity/Public-Holiday/Public-Holiday.php',
        'guard' => 'auth',
    ],
    // PDF reports of the programs (see MyModules/Print/PrintController.php, which checks who may see what)
    '/Print/Program' => [
        'name'    => 'print-program',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Print/PrintController.php';
            printProgram();
        },
    ],
    '/Print/Audit' => [
        'name'    => 'print-audit',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Print/PrintController.php';
            printAudit();
        },
    ],
    '/Print/Program-All' => [
        'name'    => 'print-program-all',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Print/PrintController.php';
            printProgramAll();
        },
    ],

    // --- Pengurusan Sisa > Sisa Makanan (files in MyModules/Waste-Management/Food-Waste) ---
    // Route names start with waste-food (the sidebar uses this to open the group).
    '/Waste-Management/Food-Waste/Premise/List' => [
        'name'  => 'waste-food-premise',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Premise/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Premise/New' => [
        'name'  => 'waste-food-premise-new',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Premise/New/New.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Premise/View' => [
        'name'  => 'waste-food-premise-view',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Premise/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Premise/Edit' => [
        'name'  => 'waste-food-premise-edit',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Premise/Edit/Edit.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Collection/List' => [
        'name'  => 'waste-food-collection',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Collection/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Collection/New' => [
        'name'  => 'waste-food-collection-new',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Collection/New/New.php',
        'guard' => 'auth',
    ],
    // The record page is shared: Review/View/View.php (see the note in its ViewController.php)
    '/Waste-Management/Food-Waste/Collection/View' => [
        'name'  => 'waste-food-collection-view',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Review/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Collection/Edit' => [
        'name'  => 'waste-food-collection-edit',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Collection/Edit/Edit.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Collection/Daily' => [
        'name'  => 'waste-food-collection-daily',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Collection/Daily/Daily.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Receipt/List' => [
        'name'  => 'waste-food-receipt',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Receipt/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Receipt/New' => [
        'name'  => 'waste-food-receipt-new',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Receipt/New/New.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Receipt/View' => [
        'name'  => 'waste-food-receipt-view',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Review/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Receipt/Edit' => [
        'name'  => 'waste-food-receipt-edit',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Receipt/Edit/Edit.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Review/List' => [
        'name'  => 'waste-food-review',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Review/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Review/View' => [
        'name'  => 'waste-food-review-view',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Review/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Composting/List' => [
        'name'  => 'waste-food-composting',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Composting/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Composting/New' => [
        'name'  => 'waste-food-composting-new',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Composting/New/New.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Composting/View' => [
        'name'  => 'waste-food-composting-view',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Composting/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Composting/Edit' => [
        'name'  => 'waste-food-composting-edit',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Composting/Edit/Edit.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Quality/List' => [
        'name'  => 'waste-food-quality',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Quality/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Quality/New' => [
        'name'  => 'waste-food-quality-new',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Quality/New/New.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Quality/View' => [
        'name'  => 'waste-food-quality-view',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Quality/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Quality/Edit' => [
        'name'  => 'waste-food-quality-edit',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Quality/Edit/Edit.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Stock/List' => [
        'name'  => 'waste-food-stock',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Stock/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Stock/New' => [
        'name'  => 'waste-food-stock-new',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Stock/New/New.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Stock/View' => [
        'name'  => 'waste-food-stock-view',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Stock/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Stock/Edit' => [
        'name'  => 'waste-food-stock-edit',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Stock/Edit/Edit.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Request/List' => [
        'name'  => 'waste-food-request',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Request/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Request/New' => [
        'name'  => 'waste-food-request-new',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Request/New/New.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Request/View' => [
        'name'  => 'waste-food-request-view',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Request/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Request/Edit' => [
        'name'  => 'waste-food-request-edit',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Request/Edit/Edit.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Action' => [
        'name'  => 'waste-food-action',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Action/Action.php',
        'guard' => 'auth',
    ],
    // --- Pengurusan Sisa > Kitar Semula (files in MyModules/Waste-Management/Recycling) ---
    // Peranan modul diperiksa oleh setiap controller (ksRequire dalam KsRules.php).
    '/Waste-Management/Recycling/Overview' => [
        'name'  => 'waste-recycling-overview',
        'file'  => 'MyModules/Waste-Management/Recycling/Overview/Overview.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Receipt' => [
        'name'  => 'waste-recycling-receipt',
        'file'  => 'MyModules/Waste-Management/Recycling/Receipt/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Receipt/Form' => [
        'name'  => 'waste-recycling-receipt-form',
        'file'  => 'MyModules/Waste-Management/Recycling/Receipt/Form/Form.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Receipt/View' => [
        'name'  => 'waste-recycling-receipt-view',
        'file'  => 'MyModules/Waste-Management/Recycling/Receipt/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Output' => [
        'name'  => 'waste-recycling-output',
        'file'  => 'MyModules/Waste-Management/Recycling/Output/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Output/Form' => [
        'name'  => 'waste-recycling-output-form',
        'file'  => 'MyModules/Waste-Management/Recycling/Output/Form/Form.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Output/View' => [
        'name'  => 'waste-recycling-output-view',
        'file'  => 'MyModules/Waste-Management/Recycling/Output/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Compound' => [
        'name'  => 'waste-recycling-compound',
        'file'  => 'MyModules/Waste-Management/Recycling/Compound/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Compound/Form' => [
        'name'  => 'waste-recycling-compound-form',
        'file'  => 'MyModules/Waste-Management/Recycling/Compound/Form/Form.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Compound/View' => [
        'name'  => 'waste-recycling-compound-view',
        'file'  => 'MyModules/Waste-Management/Recycling/Compound/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Report' => [
        'name'  => 'waste-recycling-report',
        'file'  => 'MyModules/Waste-Management/Recycling/Report/Report.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Analysis' => [
        'name'  => 'waste-recycling-analysis',
        'file'  => 'MyModules/Waste-Management/Recycling/Analysis/Analysis.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Waste' => [
        'name'  => 'waste-recycling-waste',
        'file'  => 'MyModules/Waste-Management/Recycling/Waste/Waste.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Map' => [
        'name'  => 'waste-recycling-map',
        'file'  => 'MyModules/Waste-Management/Recycling/Map/Map.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Recycling/Reference' => [
        'name'  => 'waste-recycling-reference',
        'file'  => 'MyModules/Waste-Management/Recycling/Reference/Reference.php',
        'guard' => 'auth',
    ],
    // Fail Excel Laporan & Prestasi (ReportController.php memeriksa peranan)
    '/Waste-Management/Recycling/Report/Excel' => [
        'name'    => 'waste-recycling-report-excel',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Recycling/Report/ReportController.php';
            ksReportExcel();
        },
    ],
    // Lampiran penerimaan (ViewController.php memeriksa pemilikan rekod)
    '/Waste-Management/Recycling/Receipt/Document' => [
        'name'    => 'waste-recycling-receipt-document',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Recycling/Receipt/View/ViewController.php';
            ksReceiptDocument();
        },
    ],
    // --- Pengurusan Sisa > Sisa Binaan (files in MyModules/Waste-Management/Constrution-Waste) ---
    '/Waste-Management/Construction-Waste/Overview' => [
        'name'  => 'waste-construction-overview',
        'file'  => 'MyModules/Waste-Management/Constrution-Waste/Overview/Overview.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Construction-Waste/Reconciliation' => [
        'name'  => 'waste-construction-reconciliation',
        'file'  => 'MyModules/Waste-Management/Constrution-Waste/Reconciliation/Reconciliation.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Construction-Waste/Committee' => [
        'name'  => 'waste-construction-committee',
        'file'  => 'MyModules/Waste-Management/Constrution-Waste/Committee/Committee.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Construction-Waste/Committee/Pdf' => [
        'name'    => 'waste-construction-committee-pdf',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Constrution-Waste/Committee/CommitteeController.php';
            cwCommitteePdf();
        },
    ],
    '/Waste-Management/Construction-Waste/Analysis' => [
        'name'  => 'waste-construction-analysis',
        'file'  => 'MyModules/Waste-Management/Constrution-Waste/Analysis/Analysis.php',
        'guard' => 'auth',
    ],
    // Data file of Analisis, MBSA roles only (AnalysisController.php checks who may download it)
    '/Waste-Management/Construction-Waste/Analysis/Csv' => [
        'name'    => 'waste-construction-analysis-csv',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Constrution-Waste/Analysis/AnalysisController.php';
            cwAnalysisCsv();
        },
    ],
    '/Waste-Management/Construction-Waste/Reference' => [
        'name'  => 'waste-construction-reference',
        'file'  => 'MyModules/Waste-Management/Constrution-Waste/Reference/Reference.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Construction-Waste/Help' => [
        'name'  => 'waste-construction-help',
        'file'  => 'MyModules/Waste-Management/Constrution-Waste/Help/Help.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Construction-Waste/Report' => [
        'name'  => 'waste-construction-report',
        'file'  => 'MyModules/Waste-Management/Constrution-Waste/Report/List/List.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Construction-Waste/Report/View' => [
        'name'  => 'waste-construction-report-view',
        'file'  => 'MyModules/Waste-Management/Constrution-Waste/Report/View/View.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Construction-Waste/Report/Submit' => [
        'name'  => 'waste-construction-report-submit',
        'file'  => 'MyModules/Waste-Management/Constrution-Waste/Report/Submit/Submit.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Help' => [
        'name'  => 'waste-food-help',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Help/Help.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Reference' => [
        'name'  => 'waste-food-reference',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Reference/Reference.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Report' => [
        'name'  => 'waste-food-report',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Report/Monthly/Monthly.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Food-Waste/Report/Flow' => [
        'name'  => 'waste-food-report-flow',
        'file'  => 'MyModules/Waste-Management/Food-Waste/Report/Flow/Flow.php',
        'guard' => 'auth',
    ],
    // The files of both reports (see Report/Export/ExportController.php, which checks who may download Excel)
    '/Waste-Management/Food-Waste/Report/Pdf' => [
        'name'    => 'waste-food-report-pdf',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Food-Waste/Report/Export/ExportController.php';
            fwReportPdf();
        },
    ],
    '/Waste-Management/Food-Waste/Report/Excel' => [
        'name'    => 'waste-food-report-excel',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Food-Waste/Report/Export/ExportController.php';
            fwReportExcel();
        },
    ],

    // --- Waste-Management > Industrial-Waste (PAKSI, files in MyModules/Waste-Management/Industrial-Waste) ---
    '/Waste-Management/Industrial-Waste/Dashboard' => [
        'name'  => 'waste-industrial-dashboard',
        'file'  => 'MyModules/Waste-Management/Industrial-Waste/Dashboard/Dashboard.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Industrial-Waste/Form' => [
        'name'  => 'waste-industrial-form',
        'file'  => 'MyModules/Waste-Management/Industrial-Waste/Form/Form.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Industrial-Waste/Records' => [
        'name'  => 'waste-industrial-records',
        'file'  => 'MyModules/Waste-Management/Industrial-Waste/Records/Records.php',
        'guard' => 'auth',
    ],
    '/Waste-Management/Industrial-Waste/Export-Pdf' => [
        'name'    => 'waste-industrial-export-pdf',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Industrial-Waste/IndustrialWasteController.php';
            handleIndustrialExportPdf();
        },
    ],
    '/Waste-Management/Industrial-Waste/Export-Csv' => [
        'name'    => 'waste-industrial-export-csv',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Industrial-Waste/IndustrialWasteController.php';
            handleIndustrialExportCsv();
        },
    ],
    '/Waste-Management/Industrial-Waste/Receipt-Pdf' => [
        'name'    => 'waste-industrial-receipt-pdf',
        'guard'   => 'auth',
        'methods' => ['GET', 'POST'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Industrial-Waste/IndustrialWasteController.php';
            handleIndustrialReceiptPdf();
        },
    ],
    '/Waste-Management/Industrial-Waste/Attachment' => [
        'name'    => 'waste-industrial-attachment',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Industrial-Waste/IndustrialWasteController.php';
            handleIndustrialAttachmentDownload();
        },
    ],

    // --- Pengurusan Sisa > Operasi-Kontraktor (files in MyModules/Waste-Management/Contractor-Operations) ---
    // Route names start with waste-contractor- (the sidebar uses this to open the group).
    // USERS = akaun kontraktor (dipautkan melalui opk_kontraktor.users_id): Bahagian A sahaja.
    // Laporan Bulanan JKAKS, Analisis Pintar dan Data Rujukan: pegawai MBSA sahaja.
    '/Waste-Management/Contractor-Operations/Dashboard' => [
        'name'  => 'waste-contractor-dashboard',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Dashboard/Dashboard.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER,USERS',
    ],
    '/Waste-Management/Contractor-Operations/Report' => [
        'name'  => 'waste-contractor-report',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Report/List/List.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER,USERS',
    ],
    '/Waste-Management/Contractor-Operations/Report/Form' => [
        'name'  => 'waste-contractor-report-form',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Report/Form/Form.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER,USERS',
    ],
    '/Waste-Management/Contractor-Operations/Report/View' => [
        'name'  => 'waste-contractor-report-view',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Report/View/View.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER,USERS',
    ],
    '/Waste-Management/Contractor-Operations/Kpi' => [
        'name'  => 'waste-contractor-kpi',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Kpi/Kpi.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER,USERS',
    ],
    '/Waste-Management/Contractor-Operations/Analysis' => [
        'name'  => 'waste-contractor-analysis',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Analysis/Analysis.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
    ],
    '/Waste-Management/Contractor-Operations/Reference' => [
        'name'  => 'waste-contractor-reference',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Reference/Reference.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
    ],
    '/Waste-Management/Contractor-Operations/Monthly' => [
        'name'  => 'waste-contractor-monthly',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Monthly/Summary/Summary.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Contractor' => [
        'name'  => 'waste-contractor-monthly-contractor',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Monthly/Contractor/Contractor.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Performance' => [
        'name'  => 'waste-contractor-monthly-performance',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Monthly/Performance/Performance.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Enforcement' => [
        'name'  => 'waste-contractor-monthly-enforcement',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Monthly/Enforcement/Enforcement.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Statistics' => [
        'name'  => 'waste-contractor-monthly-statistics',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Monthly/Statistics/Statistics.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Statistics/Form' => [
        'name'  => 'waste-contractor-monthly-statistics-form',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Monthly/StatisticsForm/StatisticsForm.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Disposal' => [
        'name'  => 'waste-contractor-monthly-disposal',
        'file'  => 'MyModules/Waste-Management/Contractor-Operations/Monthly/Disposal/Disposal.php',
        'guard' => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
    ],
    '/Waste-Management/Contractor-Operations/Report/Document' => [
        'name'    => 'waste-contractor-report-document',
        'guard'   => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER,USERS',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Contractor-Operations/Report/Document/DocumentController.php';
            opkServeDocument();
        },
    ],
    '/Waste-Management/Contractor-Operations/Kpi/Excel' => [
        'name'    => 'waste-contractor-kpi-excel',
        'guard'   => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER,USERS',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Contractor-Operations/Kpi/KpiController.php';
            opkKpiExcel();
        },
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Approval' => [
        'name'    => 'waste-contractor-monthly-approval',
        'guard'   => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
        'methods' => ['POST'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Contractor-Operations/Monthly/Approval/ApprovalController.php';
            opkMonthlyApproval();
        },
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Enforcement/Attachment' => [
        'name'    => 'waste-contractor-monthly-attachment',
        'guard'   => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Contractor-Operations/Monthly/Enforcement/EnforcementController.php';
            opkServeAttachment();
        },
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Statistics/Excel' => [
        'name'    => 'waste-contractor-monthly-statistics-excel',
        'guard'   => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Contractor-Operations/Monthly/Statistics/StatisticsController.php';
            opkStatisticsExcel();
        },
    ],
    '/Waste-Management/Contractor-Operations/Monthly/Disposal/Excel' => [
        'name'    => 'waste-contractor-monthly-disposal-excel',
        'guard'   => 'role:SUPERADMIN,ADMIN,REVIEWER,APPROVER',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Waste-Management/Contractor-Operations/Monthly/Disposal/DisposalController.php';
            opkDisposalExcel();
        },
    ],

    // --- Management (files in MyModules/Management) ---
    // Route names start with the menu group: wisma- / role- / users- (the sidebar uses this to open the group).
    '/Management/Wisma/Department' => [
        'name'  => 'wisma-department',
        'file'  => 'MyModules/Management/Wisma/Department/Department.php',
        'guard' => 'auth',
    ],
    '/Management/Wisma/Section' => [
        'name'  => 'wisma-section',
        'file'  => 'MyModules/Management/Wisma/Section/Section.php',
        'guard' => 'auth',
    ],
    '/Management/Wisma/Division' => [
        'name'  => 'wisma-division',
        'file'  => 'MyModules/Management/Wisma/Division/Division.php',
        'guard' => 'auth',
    ],
    '/Management/Wisma/Branch' => [
        'name'  => 'wisma-branch',
        'file'  => 'MyModules/Management/Wisma/Branch/Branch.php',
        'guard' => 'auth',
    ],
    '/Management/Role/Role' => [
        'name'  => 'role-role',
        'file'  => 'MyModules/Management/Role/Role/Role.php',
        'guard' => 'auth',
    ],
    '/Management/Role/Role-Type' => [
        'name'  => 'role-type',
        'file'  => 'MyModules/Management/Role/Role-Type/Role-Type.php',
        'guard' => 'auth',
    ],
    '/Management/Users/Users' => [
        'name'  => 'users-users',
        'file'  => 'MyModules/Management/Users/Users/Users.php',
        'guard' => 'auth',
    ],
    // --- Pengurusan Data: Program Dan Aktiviti ---
    '/Management/Data-Management/Program-Category' => [
        'name'  => 'data-program-category',
        'file'  => 'MyModules/Management/Data-Management/Program-Activity-Data/Program-Category/Program-Category.php',
        'guard' => 'auth',
    ],
    '/Management/Data-Management/Target-Group' => [
        'name'  => 'data-target-group',
        'file'  => 'MyModules/Management/Data-Management/Program-Activity-Data/Target-Group/Target-Group.php',
        'guard' => 'auth',
    ],
    '/Management/Users/Employee' => [
        'name'  => 'users-employee',
        'file'  => 'MyModules/Management/Users/Employee/Employee.php',
        'guard' => 'auth',
    ],
    '/Management/Users/Contractor' => [
        'name'  => 'users-contractor',
        'file'  => 'MyModules/Management/Users/Contractor/Contractor.php',
        'guard' => 'auth',
    ],

    // --- Management > System (files in MyModules/Management/System) ---
    '/Management/System/Audit' => [
        'name'  => 'system-audit',
        'file'  => 'MyModules/Management/System/Audit/Audit.php',
        'guard' => 'auth',
    ],
    '/Management/System/Backup-Data' => [
        'name'  => 'system-backup',
        'file'  => 'MyModules/Management/System/Backup-Data/Backup-Data.php',
        'guard' => 'auth',
    ],
    '/Management/System/Info' => [
        'name'  => 'system-info',
        'file'  => 'MyModules/Management/System/Info/Info.php',
        'guard' => 'auth',
    ],
    '/Management/System/Maintenance' => [
        'name'  => 'system-maintenance',
        'file'  => 'MyModules/Management/System/Maintenance/Maintenance.php',
        'guard' => 'auth',
    ],

    // --- Announcement (file in MyModules/Broadcast/Announcement) ---
    '/Broadcast/Announcement' => [
        'name'  => 'announcement',
        'file'  => 'MyModules/Broadcast/Announcement/Announcement.php',
        'guard' => 'auth',
    ],

    // --- Notification (file in MyModules/Notifcation) ---
    '/Notification' => [
        'name'  => 'notification',
        'file'  => 'MyModules/Notifcation/Notification.php',
        'guard' => 'auth',
    ],

    // --- Accounts (file in MyModules/Accounts) ---
    '/Accounts' => [
        'name'  => 'accounts',
        'file'  => 'MyModules/Accounts/Accounts.php',
        'guard' => 'auth',
    ],

    // --- Helpdesk (files in MyModules/Helpdesk) ---
    '/Helpdesk/Helpdesk' => [
        'name'  => 'meja-dashboard',
        'file'  => 'MyModules/Helpdesk/Helpdesk/Helpdesk.php',
        'guard' => 'auth',
    ],
    '/Helpdesk/List' => [
        'name'  => 'meja-list',
        'file'  => 'MyModules/Helpdesk/List/List.php',
        'guard' => 'auth',
    ],
    // Download a ticket attachment (files are in storage/, which the browser cannot open directly).
    // Only the owner of the ticket, Admin and Superadmin may download it (checked in helpdeskDownload()).
    '/Helpdesk/Attachment' => [
        'name'    => 'meja-attachment',
        'guard'   => 'auth',
        'methods' => ['GET'],
        'handler' => static function (): void {
            require_once ROOT_PATH . '/MyModules/Helpdesk/List/ListController.php';
            helpdeskDownload();
        },
    ],

    // --- After login ---
    // "/Dashboard" has no page of its own: it sends the user to the first Dashboard page (Eksekutif).
    '/Dashboard' => [
        'name'    => 'dashboard',
        'handler' => static function (): void {
            redirect(routeUrl('dashboard-executive'));
        },
        'guard'   => 'auth',
    ],

];
