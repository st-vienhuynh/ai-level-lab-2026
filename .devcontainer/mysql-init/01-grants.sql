-- Runs once, on a fresh mysql-data volume (after the lab user is created).
-- Lets the lab user create and use one schema per task worktree: lab_<task>.
GRANT ALL PRIVILEGES ON `lab\_%`.* TO 'lab'@'%';
