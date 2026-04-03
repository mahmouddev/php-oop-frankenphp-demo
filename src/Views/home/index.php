<?php
/** @var string $title */
/** @var string $message */
?>
<h1><?= htmlspecialchars($title) ?></h1>
<p style="font-size: 1.2rem; color: #666; margin: 20px 0;"><?= htmlspecialchars($message) ?></p>

<div style="margin-top: 30px;">
    <h2>Features</h2>
    <ul style="margin: 20px 0; padding-left: 20px;">
        <li>Native PHP OOP Structure</li>
        <li>PSR-4 Autoloading with Composer</li>
        <li>Custom Router with Dynamic Parameters</li>
        <li>Request/Response Objects</li>
        <li>MVC Architecture</li>
        <li>FrankenPHP Worker Mode Support</li>
    </ul>
</div>

<div style="margin-top: 30px;">
    <h2>API Endpoints</h2>
    <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
        <tr style="background: #f5f5f5;">
            <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Method</th>
            <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Endpoint</th>
            <th style="padding: 10px; text-align: left; border: 1px solid #ddd;">Description</th>
        </tr>
        <tr>
            <td style="padding: 10px; border: 1px solid #ddd;"><code>GET</code></td>
            <td style="padding: 10px; border: 1px solid #ddd;"><code>/api/users</code></td>
            <td style="padding: 10px; border: 1px solid #ddd;">Get all users</td>
        </tr>
        <tr>
            <td style="padding: 10px; border: 1px solid #ddd;"><code>GET</code></td>
            <td style="padding: 10px; border: 1px solid #ddd;"><code>/api/users/{id}</code></td>
            <td style="padding: 10px; border: 1px solid #ddd;">Get user by ID</td>
        </tr>
        <tr>
            <td style="padding: 10px; border: 1px solid #ddd;"><code>POST</code></td>
            <td style="padding: 10px; border: 1px solid #ddd;"><code>/api/users</code></td>
            <td style="padding: 10px; border: 1px solid #ddd;">Create new user</td>
        </tr>
    </table>
</div>
