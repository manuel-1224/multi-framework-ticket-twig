<?php
// twig-app/index.php

session_start();

// 1️⃣ Define $page EARLY — before anything else uses it
$page = $_GET['page'] ?? 'landing';

// 2️⃣ Load Composer autoload and model
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/Ticket.php';

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Emmanuel\TwigApp\Ticket; // adjust namespace if needed

// 3️⃣ Set up Twig
$loader = new FilesystemLoader(__DIR__ . '/templates');
$twig = new Environment($loader);

// 4️⃣ Prepare data folders
$usersFile = __DIR__ . '/data/users.json';
$ticketsFile = __DIR__ . '/data/tickets.json';
if (!file_exists($usersFile)) file_put_contents($usersFile, json_encode([]));
if (!file_exists($ticketsFile)) file_put_contents($ticketsFile, json_encode([]));

// --- Load users ---
$users = json_decode(file_get_contents($usersFile), true) ?: [];

// --- Handle signup ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$name || !$email || !$password) {
        echo $twig->render('signup.html.twig', ['message' => 'All fields required.']);
        exit;
    }

    foreach ($users as $u) {
        if ($u['email'] === $email) {
            echo $twig->render('signup.html.twig', ['message' => 'Email already exists.']);
            exit;
        }
    }

    $users[] = [
        'name' => $name,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT)
    ];
    file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT));
    header('Location: /?page=login');
    exit;
}

// --- Handle login ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $found = null;

    foreach ($users as $u) {
        if ($u['email'] === $email && password_verify($password, $u['password'])) {
            $found = $u;
            break;
        }
    }

    if ($found) {
        $_SESSION['user'] = $found;
        header('Location: /?page=dashboard');
        exit;
    } else {
        echo $twig->render('login.html.twig', ['message' => 'Invalid credentials']);
        exit;
    }
}

// --- Handle logout ---
if ($page === 'logout') {
    session_destroy();
    header('Location: /');
    exit;
}

// --- ROUTING ---
switch ($page) {
    case 'landing':
        echo $twig->render('landing.html.twig');
        break;

    case 'login':
        echo $twig->render('login.html.twig');
        break;

    case 'signup':
        echo $twig->render('signup.html.twig');
        break;

    case 'dashboard':
        if (!isset($_SESSION['user'])) {
            header('Location: /?page=login');
            exit;
        }
        echo $twig->render('dashboard.html.twig', ['user' => $_SESSION['user']]);
        break;

    case 'tickets':
        if (!isset($_SESSION['user'])) {
            echo $twig->render('login.html.twig', ['message' => 'Please log in first.']);
            break;
        }

        $user = $_SESSION['user'];

        // CREATE ticket
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_ticket'])) {
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $priority = $_POST['priority'] ?? 'Low';

            if ($title !== '') {
                Ticket::create([
                    'title' => $title,
                    'description' => $description,
                    'priority' => $priority,
                    'user' => $user['email']
                ]);
            }

            header('Location: /?page=tickets');
            exit;
        }

        // DELETE ticket
        if (isset($_GET['delete'])) {
            $idToDelete = $_GET['delete'];
            Ticket::delete($idToDelete);
            header('Location: /?page=tickets');
            exit;
        }

        $userTickets = Ticket::findByUser($user['email']);
        echo $twig->render('tickets.html.twig', ['tickets' => $userTickets]);
        break;

    default:
        echo $twig->render('landing.html.twig');
        break;
}
