<?php
/** @var string $title */
?>
<h1><?= htmlspecialchars($title) ?></h1>

<div style="margin-top: 20px;">
    <p>This is a demonstration of a native PHP OOP application running on FrankenPHP.</p>

    <h2 style="margin-top: 30px;">Architecture</h2>
    <p style="margin-top: 15px;">The application follows the MVC pattern with:</p>
    <ul style="margin: 15px 0; padding-left: 20px;">
        <li><strong>Models</strong> - Data layer (src/Models/)</li>
        <li><strong>Views</strong> - Presentation layer (src/Views/)</li>
        <li><strong>Controllers</strong> - Business logic (src/Controllers/)</li>
        <li><strong>Core</strong> - Framework components (src/Core/)</li>
    </ul>

    <h2 style="margin-top: 30px;">FrankenPHP Benefits</h2>
    <ul style="margin: 15px 0; padding-left: 20px;">
        <li>Built-in HTTP/2 and HTTP/3 support</li>
        <li>Worker mode for persistent PHP processes</li>
        <li>Automatic HTTPS with Let's Encrypt</li>
        <li>No nginx/Apache required</li>
        <li>Real-time capabilities with SSE</li>
    </ul>
</div>
