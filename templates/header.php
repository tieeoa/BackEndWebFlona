<?php
ob_start(); 
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Flona</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7f6;
            color: #333;
            display: flex;
            min-height: 100vh;
        }

        a { text-decoration: none; color: inherit; }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            background-color: #fefefe;
            border-right: 1px solid #eee;
            position: fixed;
            top: 0; left: 0;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            z-index: 100;
        }

        .sidebar-top { display: flex; flex-direction: column; }

        .logo-admin { padding: 20px; }
        .logo-admin img { height: 55px; width: auto; display: block; }

        .user-profile-sidebar {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            margin-bottom: 10px;
        }
        .user-icon {
            width: 40px; height: 40px;
            border: 1px solid #333;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-right: 12px;
            font-size: 1.2em;
        }
        .user-info .username { font-weight: 600; font-size: 0.95em; }
        .user-info .handle { font-size: 0.8em; color: #777; }

        /* MENU */
        .menu-list { list-style: none; padding: 0; }
        .menu-list li { margin-bottom: 3px; }
        .menu-list a {
            display: flex;
            align-items: center;
            font-size: 1em;
            font-weight: 500;
            padding: 10px 20px;
            color: #555;
            border-right: 4px solid transparent;
            transition: all 0.2s;
        }
        .menu-list li a:hover,
        .menu-list li.active > a {
            background-color: #f0f0f0;
            color: #333;
            border-right: 4px solid #471407;
        }
        .menu-icon { width: 20px; height: 20px; margin-right: 15px; }

        /* SUBMENU */
        .has-submenu > a::after {
            content: '▼'; font-size: 0.7em;
            margin-left: auto; transition: transform 0.2s;
        }
        .has-submenu.open > a::after { transform: rotate(180deg); }

        .submenu-list {
            list-style: none;
            padding-left: 5px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-in-out;
            background-color: #fafafa;
        }
        .has-submenu.open .submenu-list { max-height: 500px; }
        .submenu-list li a {
            padding: 8px 20px 8px 55px;
            font-size: 0.9em;
            font-weight: 400;
            color: #555;
            border-right: 4px solid transparent;
        }
        .submenu-list li a:hover,
        .submenu-list li.active a {
            background-color: #e5e5e5;
            border-right: 4px solid #471407;
        }

        /* LOGOUT */
        .logout { border-top: 1px solid #eee; padding: 20px; }
        .logout a {
            display: flex; align-items: center;
            font-size: 1em; font-weight: 500; color: #333;
        }
        .logout a:hover { color: #d9534f; }

        /* MAIN CONTENT */
        .main {
            margin-left: 250px;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .content { flex: 1; padding: 30px; }

        /* FOOTER */
        .footer {
            background: #eee;
            padding: 12px;
            text-align: center;
            font-size: 0.85em;
            color: #666;
        }

        /* CARD STATS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            text-align: center;
        }
        .stat-card .number {
            font-size: 2em;
            font-weight: bold;
            color: #471407;
        }
        .stat-card .label { font-size: 0.9em; color: #777; margin-top: 5px; }

        /* TABLE */
        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            overflow: hidden;
            margin-bottom: 20px;
        }
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }
        .table-header h3 { font-size: 1.1em; color: #471407; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #f0f0f0; }
        th { background-color: #f8f8f8; font-weight: 600; font-size: 0.9em; color: #555; }
        td { font-size: 0.9em; }
        tr:hover { background-color: #fafafa; }

        /* BUTTONS */
        .btn {
            padding: 6px 14px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85em;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: #471407; color: white; }
        .btn-primary:hover { background: #6a200d; }
        .btn-edit { background: #f0ad4e; color: white; }
        .btn-edit:hover { background: #ec971f; }
        .btn-delete { background: #d9534f; color: white; }
        .btn-delete:hover { background: #c9302c; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }

        /* FORM */
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            max-width: 700px;
        }
        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 0.9em;
            color: #555;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.95em;
        }
        .form-group textarea { resize: vertical; min-height: 120px; }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #471407;
        }

        /* ALERT */
        .alert {
            padding: 12px 16px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 0.9em;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .sidebar { width: 70px; align-items: center; }
            .logo-admin img { height: 30px; }
            .user-profile-sidebar { display: none; }
            .menu-list a { font-size: 0; padding: 12px 0; border-right: none !important; }
            .menu-icon { margin-right: 0; width: 25px; height: 25px; }
            .has-submenu > a::after { content: none; }
            .submenu-list { display: none; }
            .logout a { font-size: 0; justify-content: center; }
            .main { margin-left: 70px; }
            .content { padding: 20px; }
        }
    </style>
</head>
<body>