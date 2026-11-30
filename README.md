# EZ AI Bot

EZ AI Bot adds AI bot management to Arrocy EZ Dashboard. It provides dashboard screens for managing AI bot records.

## Requirement

Install and configure [Arrocy EZ Dashboard](https://github.com/arrocy/ez-dashboard) first. This plugin is an extension of the dashboard and cannot be installed by itself.

## Installation

No need to clone this repository. Install the plugin with Composer.

Run these commands from the EZ Dashboard project root. Add the GitHub repository before requiring the package:

```sh
composer config repositories.ez-ai-bot vcs https://github.com/arrocy/ez-ai-bot
composer require arrocy/ez-ai-bot:dev-main
```

Run the plugin's database migrations:

```sh
php artisan migrate
```

After installation, open **AI Bots** from the dashboard workspace menu.
