# Designer в phpMyAdmin

## Как получить схему данных

1. Импортируйте `sql/01_create_database.sql`.
2. Импортируйте `sql/02_sample_data.sql`.
3. Откройте базу данных `cinema_lab3` в phpMyAdmin.
4. Перейдите во вкладку `Designer`.
5. Если схема не построилась сразу, проверьте, что все таблицы созданы и у них есть внешние ключи.

## Что должно быть видно на схеме

- связь `Genre -> Film`
- связь `Film -> MovieSession`
- связь `CinemaHall -> MovieSession`
- связь `Visitor -> Purchase`
- связь `Purchase -> Ticket`
- связь `MovieSession -> Ticket`

Эту страницу удобно использовать как подсказку для скриншота в отчёт.
