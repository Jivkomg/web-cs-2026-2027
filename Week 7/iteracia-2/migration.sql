-- Итерация 2: колона за момента на добавяне.
-- DEFAULT CURRENT_TIMESTAMP: базата я попълва сама при INSERT.
-- Съществуващите редове получават момента, в който е изпълнена тази заявка.
ALTER TABLE electives
    ADD created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
