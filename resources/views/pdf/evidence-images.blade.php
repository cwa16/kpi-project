<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Evidence KPI</title>
    <style>
        @page { margin: 16px; }
        body { margin: 0; padding: 0; }
        .page-break { page-break-after: always; }
        img { max-width: 100%; height: auto; display: block; margin: 0 auto; }
    </style>
</head>
<body>
    @foreach ($imagePaths as $index => $imagePath)
        <div class="{{ $index < count($imagePaths) - 1 ? 'page-break' : '' }}">
            <img src="{{ $imagePath }}" alt="Evidence">
        </div>
    @endforeach
</body>
</html>
