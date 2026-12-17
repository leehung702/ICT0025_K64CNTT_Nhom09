param(
    [Parameter(Mandatory = $true)]
    [string]$InputPath
)

$ErrorActionPreference = 'Stop'
$excel = $null
$workbook = $null
$sheet = $null
try {
    $excel = New-Object -ComObject Excel.Application
    $excel.Visible = $false
    $excel.DisplayAlerts = $false
    $workbook = $excel.Workbooks.Open($InputPath, 0, $true)
    $sheet = $workbook.Worksheets.Item(1)
    $used = $sheet.UsedRange
    $rows = @()
    for ($row = 1; $row -le $used.Rows.Count; $row++) {
        $values = @()
        for ($column = 1; $column -le $used.Columns.Count; $column++) {
            $value = $used.Cells.Item($row, $column).Value2
            if ($null -eq $value) { $value = '' }
            $values += ([string]$value).Trim()
        }
        $rows += ,$values
    }
    ConvertTo-Json -InputObject @($rows) -Compress -Depth 5
    exit 0
}
catch {
    [Console]::Error.WriteLine($_.Exception.Message)
    exit 1
}
finally {
    if ($workbook) { $workbook.Close($false) | Out-Null }
    if ($excel) { $excel.Quit() }
    if ($sheet) { [void][Runtime.InteropServices.Marshal]::ReleaseComObject($sheet) }
    if ($workbook) { [void][Runtime.InteropServices.Marshal]::ReleaseComObject($workbook) }
    if ($excel) { [void][Runtime.InteropServices.Marshal]::ReleaseComObject($excel) }
    [GC]::Collect()
    [GC]::WaitForPendingFinalizers()
}
