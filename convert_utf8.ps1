# Convert source files to UTF-8 encoding
Get-ChildItem -Path "C:/Users/Alpha/Downloads/residencia veterinaria/veterinaria_ayala" -Recurse -Include *.php,*.css,*.js,*.html | ForEach-Object {
    $path = $_.FullName
    $content = Get-Content -Path $path -Raw -Encoding Default
    Set-Content -Path $path -Value $content -Encoding UTF8
}
