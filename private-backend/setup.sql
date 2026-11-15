-- PACE — Planning And Capacity Engine
-- Database schema

CREATE DATABASE IF NOT EXISTS pace_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pace_db;

-- Users
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_admin      TINYINT(1)   NOT NULL DEFAULT 0,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- Teams
CREATE TABLE teams (
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    user_id                 INT          NOT NULL,
    team_name               VARCHAR(100) NOT NULL,
    url_token               CHAR(6)      NOT NULL UNIQUE,
    member_password         VARCHAR(60)  NOT NULL,
    link1_url               VARCHAR(500) NULL,
    link1_text              VARCHAR(60)  NULL,
    link2_url               VARCHAR(500) NULL,
    link2_text              VARCHAR(60)  NULL,
    -- Sprint settings
    sprint_prefix           VARCHAR(100) NOT NULL DEFAULT 'Sprint',
    use_year                TINYINT(1)   NOT NULL DEFAULT 1,
    year_format             ENUM('yy','yyyy') NULL DEFAULT 'yyyy',
    number_format           ENUM('x','xx')    NOT NULL DEFAULT 'xx',
    sprint_duration_weeks   TINYINT      NOT NULL DEFAULT 2,
    cadence_start_date      DATE         NULL,
    starting_sprint_year    SMALLINT     NULL,
    starting_sprint_number  TINYINT      NOT NULL DEFAULT 1,
    velocity_window         TINYINT      NOT NULL DEFAULT 5,
    jira_connected          TINYINT(1)   NOT NULL DEFAULT 0,
    jira_domain             VARCHAR(255) NULL,
    jira_email              VARCHAR(255) NULL,
    jira_api_token          TEXT         NULL,
    jira_board_id           VARCHAR(50)  NULL,
    jira_sp_field           VARCHAR(50)  NULL DEFAULT 'customfield_10016',
    jira_synced_at          TIMESTAMP    NULL,
    created_at              TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Sprints
CREATE TABLE sprints (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    team_id          INT          NOT NULL,
    sprint_year      SMALLINT     NULL,
    sprint_number    TINYINT      NOT NULL,
    sprint_name     VARCHAR(255)  NULL,
    state            ENUM('to_be_planned','in_progress','completed') NOT NULL DEFAULT 'to_be_planned',
    -- Set when sprint is started (locked values)
    planned_points   INT          NULL,
    locked_avail_pct DECIMAL(5,2) NULL,
    locked_capacity  DECIMAL(7,2) NULL,
    -- Set for planned sprint (from availability tab)
    sprint_holidays  DECIMAL(4,1) NOT NULL DEFAULT 0,
    -- Set when sprint is closed
    velocity         INT          NULL,
    notes            TEXT         NULL,
    jira_sprint_id   VARCHAR(50)  NULL,
    jira_state       VARCHAR(20)  NULL,
    avail_locked     TINYINT(1)   NOT NULL DEFAULT 0,
    jira_synced_at   TIMESTAMP    NULL,
    sprint_business_days    TINYINT      NULL,
    jira_start_date         DATE         NULL,
    jira_end_date           DATE         NULL,
    created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
);

-- Team members (persistent across sprints)
CREATE TABLE team_members (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    team_id    INT          NOT NULL,
    name       VARCHAR(100) NOT NULL DEFAULT '',
    role       VARCHAR(60)  NOT NULL DEFAULT 'Developer',
    holidays   DECIMAL(4,1) NOT NULL DEFAULT 0,
    pto        DECIMAL(4,1) NOT NULL DEFAULT 0,
    focus_pct  TINYINT      NOT NULL DEFAULT 80,
    notes      VARCHAR(255) NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
);

-- Custom roles per team
CREATE TABLE custom_roles (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    team_id    INT         NOT NULL,
    role_name  VARCHAR(60) NOT NULL,
    UNIQUE KEY (team_id, role_name),
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
);