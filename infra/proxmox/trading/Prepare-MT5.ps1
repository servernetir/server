[CmdletBinding()]
param(
    [Parameter(Mandatory=$true)]
    [ValidateSet('TR-1','TR-2','TR-3')]
    [string]$ProfileName,
    [switch]$VerifyOnly
)
# Run via the guest agent on a new, unassigned Windows guest. No broker sign-in.
Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
$profiles = @{
    'TR-1' = @(2,4,60,2)
    'TR-2' = @(4,8,100,5)
    'TR-3' = @(8,16,200,10)
}
$cores,$ram,$disk,$count = $profiles[$ProfileName]
$os = Get-CimInstance Win32_OperatingSystem
$sys = Get-CimInstance Win32_ComputerSystem
if ($os.BuildNumber -ne '20348' -or $os.ProductType -ne 3 -or $sys.NumberOfLogicalProcessors -ne $cores -or
    [math]::Round($sys.TotalPhysicalMemory / 1GB) -ne $ram) { throw 'Profile or operating system mismatch' }
$part = Get-Partition -DriveLetter C
if ((Get-Disk -Number $part.DiskNumber).Size -ne $disk * 1GB) { throw 'Disk profile mismatch' }
function Confirm-MetaQuotesFile([string]$File) {
    $cert = Get-AuthenticodeSignature -LiteralPath $File
    if ($cert.Status -ne 'Valid' -or $cert.SignerCertificate.Subject -notmatch '(?i)(^|, )O="?MetaQuotes( Software)?( Corp\.?| Ltd\.?)?(,|"|$)') {
        throw 'MetaQuotes signature required'
    }
}
$desktop = [Environment]::GetFolderPath('CommonDesktopDirectory')
$guard = [Threading.Mutex]::new($false,'Global\ServerNetTradingSetup')
if (!$guard.WaitOne(0)) { throw 'Setup already running' }
$installer = $null
try {
    if ($part.Size -lt (($disk-2)*1GB)) {
        if ($VerifyOnly) { throw 'C partition expansion required' }
        $limits = Get-PartitionSupportedSize -DriveLetter C
        if ($limits.SizeMax -lt (($disk-2)*1GB)) { throw 'Non-contiguous free space' }
        Resize-Partition -DriveLetter C -Size $limits.SizeMax
    }
    $shell = New-Object -ComObject WScript.Shell
    $versions = @()
    foreach ($n in 1..$count) {
        $name = 'MetaTrader 5 - {0:00}' -f $n
        $dir = Join-Path $env:ProgramFiles $name
        $exe = Join-Path $dir 'terminal64.exe'
        if (!(Test-Path -LiteralPath $exe -PathType Leaf)) {
            if ($VerifyOnly -or (Test-Path -LiteralPath $dir)) { throw "Missing or partial installation $n" }
            if (!$installer) {
                $installer = Join-Path $env:windir ('Temp\mt5-' + [guid]::NewGuid().ToString('N') + '.exe')
                Invoke-WebRequest -UseBasicParsing -Uri 'https://download.mql5.com/cdn/web/metaquotes.software.corp/mt5/mt5setup.exe' -OutFile $installer -TimeoutSec 120
                Confirm-MetaQuotesFile $installer
            }
            $proc = Start-Process -FilePath $installer -ArgumentList ('/auto /path:"' + $dir + '"') -PassThru
            if (!$proc.WaitForExit(360000) -or $proc.ExitCode -ne 0) { throw "Installer did not complete for $n" }
        }
        Confirm-MetaQuotesFile $exe
        $versions += (Get-Item -LiteralPath $exe).VersionInfo.FileVersion
        $link = Join-Path $desktop ($name + '.lnk')
        if (!$VerifyOnly -and !(Test-Path -LiteralPath $link)) {
            $shortcut = $shell.CreateShortcut($link)
            $shortcut.TargetPath = $exe
            $shortcut.WorkingDirectory = $dir
            $shortcut.Save()
        }
        if (!(Test-Path -LiteralPath $link) -or $shell.CreateShortcut($link).TargetPath -ne $exe) {
            throw "Invalid shortcut $n"
        }
    }
    [pscustomobject]@{Profile=$ProfileName; Installations=$versions.Count; Versions=$versions; SystemGB=[math]::Round((Get-Volume -DriveLetter C).Size/1GB,1)} | ConvertTo-Json -Compress
} finally {
    if ($installer -and (Test-Path -LiteralPath $installer)) { Remove-Item -LiteralPath $installer }
    $guard.ReleaseMutex()
    $guard.Dispose()
}
