<?php

namespace App;

use Monolog\Logger as MonologLogger;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Formatter\LineFormatter;

class Logger {
    private $logger;

    public function __construct() {
        $this->logger = new MonologLogger('congo-afrique');

        // Format de log personnalisé
        $dateFormat = "Y-m-d H:i:s";
        $output = "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n";
        $formatter = new LineFormatter($output, $dateFormat);

        // Handler pour les logs quotidiens
        $dailyHandler = new RotatingFileHandler(
            __DIR__ . '/../logs/app.log',
            30, // Garde 30 jours d'historique
            MonologLogger::INFO
        );
        $dailyHandler->setFormatter($formatter);
        $this->logger->pushHandler($dailyHandler);

        // Handler pour les erreurs
        $errorHandler = new StreamHandler(
            __DIR__ . '/../logs/error.log',
            MonologLogger::ERROR
        );
        $errorHandler->setFormatter($formatter);
        $this->logger->pushHandler($errorHandler);
    }

    public function logArticleSubmission($articleId, $authorId, $title) {
        $this->logger->info('Nouvelle soumission d\'article', [
            'article_id' => $articleId,
            'author_id' => $authorId,
            'title' => $title
        ]);
    }

    public function logArticlePublication($articleId, $title) {
        $this->logger->info('Article publié', [
            'article_id' => $articleId,
            'title' => $title
        ]);
    }

    public function logError($message, $context = []) {
        $this->logger->error($message, $context);
    }
} 