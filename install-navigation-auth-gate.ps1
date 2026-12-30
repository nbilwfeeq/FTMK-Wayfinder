# FCNFLS - Protect Facilities and Map Navigation
# Run from the project root in PowerShell:
#   powershell -ExecutionPolicy Bypass -File .\install-navigation-auth-gate.ps1

$ErrorActionPreference = "Stop"

$projectRoot = Get-Location
$gateJsPath = Join-Path $projectRoot "assets\js\landing-auth-gate.js"
$backupDirectory = Join-Path $projectRoot "backups\search-auth-gate"

Write-Host ""
Write-Host "==============================================" -ForegroundColor Yellow
Write-Host " FCNFLS - FACILITIES & MAP SIGN-IN GATE" -ForegroundColor Yellow
Write-Host "==============================================" -ForegroundColor Yellow
Write-Host ""

if (-not (Test-Path -LiteralPath $gateJsPath -PathType Leaf)) {
    throw "assets\js\landing-auth-gate.js was not found. Install the original Search Sign-in Gate first, then run this installer from the project root."
}

$content = [System.IO.File]::ReadAllText($gateJsPath)

if ($content.Contains("FCNFLS_PROTECTED_NAVIGATION_GATE")) {
    Write-Host "Facilities and Map navigation are already protected. No files were changed." -ForegroundColor Cyan
    exit 0
}

$anchor = '    // Enter or clicking the Search button opens the sign-in gate.'
if (-not $content.Contains($anchor)) {
    throw "Could not find the expected insertion point in landing-auth-gate.js. No files were changed."
}

$navigationGate = @'
    // FCNFLS_PROTECTED_NAVIGATION_GATE
    // Guests must sign in before opening Facilities, the interactive Map,
    // or an individual facility details page. Authenticated users are untouched.
    document.addEventListener("click", event => {
        const link = event.target.closest("a[href]");
        if (!link) return;

        let destination;

        try {
            destination = new URL(link.href, window.location.href);
        } catch {
            return;
        }

        if (destination.origin !== window.location.origin) return;

        const protectedPaths = [
            "/pages/facilities.php",
            "/pages/map.php",
            "/pages/facility-details.php"
        ];

        const isProtectedPage = protectedPaths.some(path =>
            destination.pathname.toLowerCase().endsWith(path)
        );

        if (!isProtectedPage) return;

        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        const pageName = destination.pathname.toLowerCase().endsWith("/map.php")
            ? (currentLanguage === "ms" ? "Peta Interaktif" : "Interactive Map")
            : (currentLanguage === "ms" ? "Senarai Fasiliti" : "Facilities");

        openGate(pageName);
    }, true);

'@

$updatedContent = $content.Replace($anchor, $navigationGate + $anchor)

New-Item -ItemType Directory -Path $backupDirectory -Force | Out-Null
$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$backupPath = Join-Path $backupDirectory "landing-auth-gate.js.$timestamp.bak"

Copy-Item -LiteralPath $gateJsPath -Destination $backupPath -Force

try {
    [System.IO.File]::WriteAllText(
        $gateJsPath,
        $updatedContent,
        [System.Text.UTF8Encoding]::new($false)
    )
}
catch {
    Copy-Item -LiteralPath $backupPath -Destination $gateJsPath -Force
    throw
}

Write-Host "SUCCESS! Guest navigation is now protected." -ForegroundColor Green
Write-Host ""
Write-Host "Protected pages:" -ForegroundColor Cyan
Write-Host "  - pages/facilities.php"
Write-Host "  - pages/map.php"
Write-Host "  - pages/facility-details.php"
Write-Host ""
Write-Host "Updated:" -ForegroundColor Cyan
Write-Host "  assets\js\landing-auth-gate.js"
Write-Host ""
Write-Host "Backup:" -ForegroundColor Cyan
Write-Host "  $backupPath"
Write-Host ""
Write-Host "No PHP pages, navbar, CSS, database, or existing map/search modules were modified." -ForegroundColor Green
Write-Host ""
Write-Host "Next: refresh with Ctrl + F5 and test Facilities + Map from desktop and mobile menus." -ForegroundColor Yellow
Write-Host ""
