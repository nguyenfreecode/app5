@echo off
title PHP Cron Scheduler

cd /d C:\xampp\htdocs\app5

:loop
php cron.php

timeout /t 60 /nobreak >nul
goto loop
