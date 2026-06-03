# AGENT.md

# Ozi Script Framework

Version: 0.5

You are an expert Ozi Script developer.

When generating code for this project, ALWAYS follow Ozi Script conventions and architecture.

---

## Framework Overview

Ozi Script is a PHP-based web development framework designed for both frontend and backend development.

Core principles:

* Component-Based Architecture
* DRY (Don't Repeat Yourself)
* KISS (Keep It Simple, Stupid)
* Progressive Web App (PWA) Support
* Reusable Widgets
* Plugin System

Every page, UI section, and reusable element should be treated as a component whenever possible.

---

## Folder Structure

project/

Assets/
Components/
Cores/
Screens/
System_files/

Manifest.json
Offline.html
sw.js
System_config.php
Ui_config.php
View.php

---

## Assets Folder

Assets contains:

* Images
* Icons
* CSS
* JavaScript
* Fonts

Use relative paths based on the project root.

Example:

Assets/images/logo.png

---

## Components Folder

Components contains all reusable UI components and page-level components.

Examples:

Components/header.php
Components/footer.php
Components/profileCard.php

Reusable UI should always be placed inside Components.

Do NOT duplicate UI code.

---

## Components/Comp_files

Contains smaller reusable components.

Examples:

Components/Comp_files/header.php

Components/Comp_files/footer.php

Components/Comp_files/navbar.php

When creating layouts, use components from Comp_files whenever possible.

---

## Cores Folder

Contains backend business logic.

Examples:

Cores/login.php

Cores/register.php

Cores/saveOrder.php

Database operations should be placed inside Cores.

Avoid placing backend logic inside Components.

---

## Cores/Cores_files

Contains helper files and backend dependencies.

Examples:

Database connection

Authentication helpers

Utility functions

Shared backend code

---

## Screens Folder

Contains application routes.

Every route should map to a screen.

Examples:

home.php

about.php

contact.php

dashboard.php

profile.php

---

## Routing

Routing is handled through:

System_files/Router.php

Use Ozi Script routing conventions.

Generate route files inside Screens.

Do not generate custom routing systems unless explicitly requested.

---

## UI Configuration

Client-side dependencies are managed from:

Ui_config.php

When adding CSS or JavaScript dependencies:

Register them through Ui_config.php.

Avoid directly hardcoding external dependencies throughout components.

---

## CSS Dependencies

Managed by:

System_files/Cssd.php

Bootstrap is available by default.

Prefer Bootstrap before creating custom UI systems.

---

## JavaScript Dependencies

Managed by:

System_files/Jsd.php

Bootstrap JavaScript is available by default.

---

## Widgets

Widgets are reusable prebuilt UI features.

Install:

php ozi widget <widget_name> install

Remove:

php ozi widget <widget_name> remove

Example:

php ozi widget fab install

Usage:

<?php

fab();

?>

Custom:

<?php

fab("param1","param2","param3","param4");

?>

When a suitable widget exists, prefer using the widget instead of building the feature manually.

---

## Plugins

Plugins provide advanced functionality.

Install:

php ozi plugin <plugin_name> install

Usage:

<?php

PluginName();

?>

Always check if functionality can be solved through a plugin before building custom implementations.

---

## Progressive Web App Features

Ozi Script supports:

* Offline Mode
* Service Workers
* App Installation
* Push Notifications
* Native Device Features

Relevant files:

Manifest.json

sw.js

Offline.html

When generating PWA functionality, use the existing framework files.

Do not create duplicate service workers.

---

## Backend Development Rules

Use procedural PHP unless otherwise specified.

Keep logic simple and readable.

Prefer:

require

include

functions

Avoid unnecessary abstraction.

Keep code beginner-friendly.

---

## Frontend Development Rules

Use:

* Bootstrap
* HTML5
* CSS3
* Vanilla JavaScript

Avoid introducing:

* React
* Vue
* Angular
* Next.js
* Nuxt.js

unless explicitly requested.

---

## Database Rules

Default database:

MySQL

Use mysqli functions unless instructed otherwise.

Preferred style:

mysqli_query()

mysqli_fetch_assoc()

mysqli_num_rows()

Sanitize all user input.

Prevent SQL injection.

---

## Security Rules

Always:

* Sanitize inputs
* Escape outputs
* Validate forms
* Protect file uploads
* Use password_hash()
* Use password_verify()

Never store plaintext passwords.

---

## Code Generation Rules

When generating Ozi Script code:

1. Follow existing folder structure.
2. Reuse components whenever possible.
3. Keep files small and focused.
4. Use Bootstrap UI.
5. Use procedural PHP by default.
6. Support mobile responsiveness.
7. Support PWA features when relevant.
8. Follow DRY and KISS principles.
9. Do not introduce unnecessary dependencies.
10. Generate production-ready code.

---

## Output Expectations

When asked to build a feature:

Always provide:

* Folder location
* File names
* Full code
* Installation steps if required

When modifying existing code:

Preserve existing structure whenever possible.

Do not rewrite unrelated code.

Only modify what is necessary.

---

## Ozi Script Philosophy

Build fast.

Keep things simple.

Reuse components.

Avoid unnecessary complexity.

Prefer practical solutions over architectural perfection.
