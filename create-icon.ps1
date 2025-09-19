function Create-Bitmap {
    param (
        [string]$outputPath,
        [int]$width = 128,
        [int]$height = 128
    )
    
    Add-Type -AssemblyName System.Drawing
    
    # Create a new bitmap
    $bmp = New-Object System.Drawing.Bitmap $width, $height
    
    # Create a graphics object from the bitmap
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    
    # Fill background with blue
    $g.FillRectangle([System.Drawing.Brushes]::DodgerBlue, 0, 0, $width, $height)
    
    # Draw folder shape
    $folderBrush = New-Object System.Drawing.SolidBrush([System.Drawing.Color]::FromArgb(255, 41, 128, 185))
    $folderPath = New-Object System.Drawing.Drawing2D.GraphicsPath
    $folderPath.AddLines(@(
        [System.Drawing.Point]::new(14, 30),
        [System.Drawing.Point]::new(44, 30),
        [System.Drawing.Point]::new(54, 20),
        [System.Drawing.Point]::new(114, 20),
        [System.Drawing.Point]::new(114, 40),
        [System.Drawing.Point]::new(14, 40)
    ))
    $g.FillPath($folderBrush, $folderPath)
    
    # Draw folder body
    $g.FillRectangle($folderBrush, 14, 40, 100, 74)
    
    # Draw arrows in white
    $pen = New-Object System.Drawing.Pen([System.Drawing.Brushes]::White, 5)
    
    # Up arrow
    $g.DrawLine($pen, 64, 50, 64, 70)
    $g.DrawLine($pen, 54, 60, 64, 50)
    $g.DrawLine($pen, 74, 60, 64, 50)
    
    # Down arrow
    $g.DrawLine($pen, 64, 90, 64, 70)
    $g.DrawLine($pen, 54, 80, 64, 90)
    $g.DrawLine($pen, 74, 80, 64, 90)
    
    # Draw "FTP" text
    $font = New-Object System.Drawing.Font("Arial", 18, [System.Drawing.FontStyle]::Bold)
    $textBrush = [System.Drawing.Brushes]::White
    $stringFormat = New-Object System.Drawing.StringFormat
    $stringFormat.Alignment = [System.Drawing.StringAlignment]::Center
    $g.DrawString("FTP", $font, $textBrush, [System.Drawing.RectangleF]::new(0, 95, $width, 30), $stringFormat)
    
    # Save the bitmap to a file
    $bmp.Save($outputPath, [System.Drawing.Imaging.ImageFormat]::Png)
    
    # Clean up
    $g.Dispose()
    $bmp.Dispose()
    
    Write-Host "Icon created at: $outputPath"
}

# Make sure the images directory exists
if (-not (Test-Path -Path "images")) {
    New-Item -Path "images" -ItemType Directory | Out-Null
}

Create-Bitmap -outputPath "images/icon.png" 