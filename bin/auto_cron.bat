@echo off
title PHP Cron Scheduler

cd /d "%~dp0.."

:loop
php bin\cron.php

timeout /t 60 /nobreak >nul
goto loop
