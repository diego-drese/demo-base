#!/bin/sh
# Healthcheck único das imagens PHP: a mesma imagem roda a API (HTTP), o Horizon e o agendador.
# O Horizon e o agendador tocam um arquivo de batimento a cada minuto (routes/console.php).
# O PID 1 é o tini (ADR-036), mas a linha de comando dele traz o comando do container (`tini -- ... horizon`).
CMD=$(tr '\0' ' ' </proc/1/cmdline)
if echo "$CMD" | grep -qE 'queue:work|horizon'; then
    find /var/www/api/storage/framework/worker-heartbeat -mmin -5 2>/dev/null | grep -q .
elif echo "$CMD" | grep -q 'schedule:work'; then
    find /var/www/api/storage/framework/scheduler-heartbeat -mmin -3 2>/dev/null | grep -q .
else
    curl -fsS http://127.0.0.1:8000/up >/dev/null
fi
