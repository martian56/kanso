CREATE TABLE IF NOT EXISTS project_aliases (
    workspace_id INT UNSIGNED NOT NULL,
    identifier VARCHAR(5) NOT NULL,
    project_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (workspace_id, identifier),
    KEY idx_project_aliases_project (project_id),
    CONSTRAINT fk_project_aliases_project FOREIGN KEY (project_id, workspace_id) REFERENCES projects (id, workspace_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
