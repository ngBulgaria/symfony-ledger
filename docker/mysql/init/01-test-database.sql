-- Runs only when the mysql_data volume is created for the first time.
CREATE DATABASE IF NOT EXISTS ledger_test;
GRANT ALL PRIVILEGES ON ledger_test.* TO 'ledger'@'%';
