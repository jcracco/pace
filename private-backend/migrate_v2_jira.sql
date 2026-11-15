-- PACE v2 — Migration: Jira integration
-- Run this against your existing pace_db before deploying v2 code.

-- Teams: Jira connection fields
ALTER TABLE teams ADD COLUMN jira_connected    TINYINT(1)    NOT NULL DEFAULT 0     AFTER velocity_window;
ALTER TABLE teams ADD COLUMN jira_domain       VARCHAR(255)  NULL                   AFTER jira_connected;
ALTER TABLE teams ADD COLUMN jira_email        VARCHAR(255)  NULL                   AFTER jira_domain;
ALTER TABLE teams ADD COLUMN jira_api_token    TEXT          NULL                   AFTER jira_email;
ALTER TABLE teams ADD COLUMN jira_board_id     VARCHAR(50)   NULL                   AFTER jira_api_token;
ALTER TABLE teams ADD COLUMN jira_sp_field     VARCHAR(50)   NULL DEFAULT 'customfield_10016' AFTER jira_board_id;
ALTER TABLE teams ADD COLUMN jira_synced_at    TIMESTAMP     NULL                   AFTER jira_sp_field;

-- Sprints: Jira sync fields
ALTER TABLE sprints ADD COLUMN sprint_name          VARCHAR(255)    NULL                   AFTER sprint_number;
ALTER TABLE sprints ADD COLUMN jira_sprint_id       VARCHAR(50)     NULL                   AFTER notes;
ALTER TABLE sprints ADD COLUMN jira_state           VARCHAR(20)     NULL                   AFTER jira_sprint_id;
ALTER TABLE sprints ADD COLUMN avail_locked         TINYINT(1)      NOT NULL DEFAULT 0     AFTER jira_state;
ALTER TABLE sprints ADD COLUMN jira_synced_at       TIMESTAMP       NULL                   AFTER avail_locked;
ALTER TABLE sprints ADD COLUMN sprint_business_days TINYINT         NULL                   AFTER jira_synced_at;
ALTER TABLE sprints ADD COLUMN jira_start_date      DATE            NULL                   AFTER sprint_business_days;
ALTER TABLE sprints ADD COLUMN jira_end_date        DATE            NULL                   AFTER jira_start_date;
