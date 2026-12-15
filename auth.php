<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function currentUser(): ?array
{
    return $_SESSION["user"] ?? null;
}

function isLoggedIn(): bool
{
    return isset($_SESSION["user"]);
}

function isAdmin(): bool
{
    return (($_SESSION["user"]["role"] ?? "user") === "admin");
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}
