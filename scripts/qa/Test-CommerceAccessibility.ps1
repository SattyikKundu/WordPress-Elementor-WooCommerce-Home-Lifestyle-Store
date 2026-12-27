
<#
.SYNOPSIS
    Verify accessibility of the local WooCommerce storefront.

.DESCRIPTION
    Performs read-only HTTP smoke tests against commerce pages,
    records response times, and reports unexpected redirects.

    Does not create orders, modify configuration, or execute
    standalone PHP verification utilities.
#>

param(
    [ValidateRange(10, 180)]
    [int]$TimeoutSeconds = 60
)

$ErrorActionPreference = "Stop"

$baseUrl = "http://home-lifestyle-store.test"

$pages = @(
    @{ Name = "Shop"; Path = "/shop/" }
    @{ Name = "Cart"; Path = "/cart/" }
    @{ Name = "Checkout"; Path = "/checkout/" }
    @{ Name = "My Account"; Path = "/my-account/" }
)

$passed = 0
$failed = 0

Write-Host "`n=== COMMERCE ACCESSIBILITY ==="

# Verify each commerce page independently.
foreach ($page in $pages) {

    $url = $baseUrl + $page.Path
    $timer = [Diagnostics.Stopwatch]::StartNew()

    try {

        # Request the page and allow normal WooCommerce redirects.
        $response = Invoke-WebRequest `
            -Uri $url `
            -UseBasicParsing `
            -TimeoutSec $TimeoutSeconds `
            -MaximumRedirection 5

        $finalUrl = $response.BaseResponse.ResponseUri.AbsoluteUri

        # Reject redirects outside the local demonstration site.
        if (([uri]$finalUrl).Host -ne ([uri]$baseUrl).Host) {
            throw "Unexpected external redirect: $finalUrl"
        }

        # Require a successful HTTP response.
        if ($response.StatusCode -ne 200) {
            throw "Unexpected HTTP status: $($response.StatusCode)"
        }

        $passed++

        Write-Host (
            "[PASS] {0} - HTTP {1} - {2} ms" -f `
            $page.Name,
            $response.StatusCode,
            $timer.ElapsedMilliseconds
        ) -ForegroundColor Green

        # Report redirects separately from accessibility results.
        if ($finalUrl.TrimEnd("/") -ne $url.TrimEnd("/")) {
            Write-Host "       Redirected to: $finalUrl"
        }

        # Flag slow responses without treating them as HTTP failures.
        if ($timer.ElapsedMilliseconds -gt 10000) {
            Write-Warning "Slow response; performance review recommended."
        }

    }
    catch {

        # Record failures while continuing with the remaining pages.
        $failed++

        Write-Host (
            "[FAIL] {0} - {1}" -f `
            $page.Name,
            $_.Exception.Message
        ) -ForegroundColor Red

    }
    finally {

        # Stop timing regardless of the request outcome.
        $timer.Stop()

    }
}

Write-Host "`n=== VERIFICATION SUMMARY ==="
Write-Host "Passed: $passed"
Write-Host "Failed: $failed"
Write-Host "Total:  $($pages.Count)"

# Return a failing exit code when any page is inaccessible.
if ($failed -gt 0) {
    exit 1
}

Write-Host "Commerce accessibility verified." -ForegroundColor Green

exit 0
