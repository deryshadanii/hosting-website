<?php

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

function isLoggedIn()
{
  return isset($_SESSION['user_id']);
}

function currentUserId()
{
  return $_SESSION['user_id'] ?? null;
}

function currentUserName()
{
  return $_SESSION['user_name'] ?? null;
}

function currentUserRole()
{
  return $_SESSION['user_role'] ?? null;
}

function requireLogin()
{
  if (!isLoggedIn()) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
  }
}

function requireRole($role)
{
  requireLogin();

  if (currentUserRole() !== $role) {
    header("Location: " . BASE_URL . "/index.php");
    exit;
  }
}

function redirectByRole($role)
{
  if ($role === 'admin') {
    header("Location: " . BASE_URL . "/admin/dashboard.php");
    exit;
  }

  if ($role === 'seller') {
    header("Location: " . BASE_URL . "/seller/dashboard.php");
    exit;
  }

  if ($role === 'buyer') {
    header("Location: " . BASE_URL . "/buyer/dashboard.php");
    exit;
  }

  header("Location: " . BASE_URL . "/index.php");
  exit;
}
