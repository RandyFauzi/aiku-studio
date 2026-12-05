-- Generated from Laravel migrations in SQLite :memory:. Structure only; no rows.
-- SQLite representation, not a MySQL restore script. Logical joins: docs/AI_CONTEXT.md.

CREATE TABLE "admin_notes" ("id" integer primary key autoincrement not null, "user_id" integer not null, "assigned_to_user_id" integer, "title" varchar not null, "content" text, "type" varchar not null default 'note', "priority" varchar not null default 'normal', "note_date" date not null, "is_pinned" tinyint(1) not null default '0', "is_completed" tinyint(1) not null default '0', "completed_at" datetime, "completed_by_user_id" integer, "checklist_items" text, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, foreign key("assigned_to_user_id") references "users"("id") on delete set null, foreign key("completed_by_user_id") references "users"("id") on delete set null);

CREATE TABLE "attendances" ("id" integer primary key autoincrement not null, "user_id" integer not null, "contributor_id" integer not null, "contributor_name" varchar not null, "work_date" date not null, "checked_in_at" datetime not null, "latitude" numeric, "longitude" numeric, "accuracy_m" double, "gps_captured_at" datetime, "created_at" datetime, "updated_at" datetime, "checkin_method" varchar not null default ('gps'), "client_ip" varchar, "wifi_verified" tinyint(1) not null default ('0'), "attendance_status" varchar not null default 'hadir', "notes" varchar);

CREATE TABLE "cache" ("key" varchar not null, "value" text not null, "expiration" integer not null, primary key ("key"));

CREATE TABLE "cache_locks" ("key" varchar not null, "owner" varchar not null, "expiration" integer not null, primary key ("key"));

CREATE TABLE "contributors" ("id" integer primary key autoincrement not null, "nama" varchar, "no_wa" varchar, "domisili" varchar, "no_rek" varchar, "shift" varchar, "hp" varchar, "email" varchar, "role" varchar not null default 'contributor', "badge_color" varchar);

CREATE TABLE "daily_work_reports" ("id" integer primary key autoincrement not null, "user_id" integer not null, "contributor_id" integer not null, "contributor_name" varchar not null, "work_date" date not null, "total_duration_minutes" integer not null, "phones" text not null, "revision" integer not null default '1', "created_at" datetime, "updated_at" datetime, "phone_durations" text, "phone_emails" text, "phone_tasks" text, "shift_label" varchar, "notes" varchar, "is_validated" tinyint(1) not null default '0');

CREATE TABLE "device_accounts" ("id" integer primary key autoincrement not null, "phone_key" varchar not null, "email" varchar not null, "account_name" varchar, "is_active" tinyint(1) not null default '0', "activated_at" datetime, "created_at" datetime, "updated_at" datetime, "kamerakita_partner_id" varchar, "kamerakita_partner_code" varchar, "kamerakita_status" varchar);

CREATE TABLE "failed_jobs" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "connection" text not null, "queue" text not null, "payload" text not null, "exception" text not null, "failed_at" datetime not null default CURRENT_TIMESTAMP);

CREATE TABLE "investor_device_contracts" ("id" integer primary key autoincrement not null, "investor_id" integer not null, "device_key" varchar not null, "device_code" varchar not null, "rate_per_hour_idr" integer not null default '10000', "rate_basis" varchar not null default 'billable', "effective_from" date, "effective_to" date, "is_active" tinyint(1) not null default '1', "notes" varchar, "created_at" datetime, "updated_at" datetime, foreign key("investor_id") references "investors"("id") on delete cascade);

CREATE TABLE "investor_payouts" ("id" integer primary key autoincrement not null, "investor_id" integer not null, "period_id" varchar not null, "period_name" varchar not null, "total_billable_hours" numeric not null default '0', "total_amount_idr" integer not null default '0', "status" varchar not null default 'pending', "paid_at" datetime, "notes" text, "created_at" datetime, "updated_at" datetime, foreign key("investor_id") references "investors"("id") on delete cascade);

CREATE TABLE "investors" ("id" integer primary key autoincrement not null, "code" varchar not null, "name" varchar not null, "no_wa" varchar, "email" varchar, "bank_name" varchar, "no_rek" varchar, "account_holder" varchar, "is_active" tinyint(1) not null default ('1'), "notes" text, "created_at" datetime, "updated_at" datetime, "user_id" integer, foreign key("user_id") references "users"("id") on delete set null);

CREATE TABLE "job_batches" ("id" varchar not null, "name" varchar not null, "total_jobs" integer not null, "pending_jobs" integer not null, "failed_jobs" integer not null, "failed_job_ids" text not null, "options" text, "cancelled_at" integer, "created_at" integer not null, "finished_at" integer, primary key ("id"));

CREATE TABLE "jobs" ("id" integer primary key autoincrement not null, "queue" varchar not null, "payload" text not null, "attempts" integer not null, "reserved_at" integer, "available_at" integer not null, "created_at" integer not null);

CREATE TABLE "mcp_connections" ("id" varchar not null, "user_id" integer not null, "name" varchar not null, "client_type" varchar not null default 'custom', "token_hash" varchar, "token_suffix" varchar, "token_encrypted" text, "account_version" integer not null default '1', "expires_at" datetime, "last_used_at" datetime, "revoked_at" datetime, "created_at" datetime, "updated_at" datetime, foreign key("user_id") references "users"("id") on delete cascade, primary key ("id"));

CREATE TABLE "mcp_tool_calls" ("id" integer primary key autoincrement not null, "trace_id" varchar not null, "mcp_connection_id" varchar, "user_id" integer, "role" varchar, "method" varchar not null, "tool_name" varchar, "input_digest" text, "outcome" varchar not null, "http_status" integer not null default '200', "latency_ms" integer not null default '0', "ip_address" varchar, "created_at" datetime not null default CURRENT_TIMESTAMP);

CREATE TABLE "migrations" ("id" integer primary key autoincrement not null, "migration" varchar not null, "batch" integer not null);

CREATE TABLE "oauth_access_tokens" ("id" varchar not null, "user_id" integer, "client_id" varchar not null, "name" varchar, "scopes" text, "revoked" tinyint(1) not null, "created_at" datetime, "updated_at" datetime, "expires_at" datetime, primary key ("id"));

CREATE TABLE "oauth_auth_codes" ("id" varchar not null, "user_id" integer not null, "client_id" varchar not null, "scopes" text, "revoked" tinyint(1) not null, "expires_at" datetime, primary key ("id"));

CREATE TABLE "oauth_clients" ("id" varchar not null, "owner_type" varchar, "owner_id" integer, "name" varchar not null, "secret" varchar, "provider" varchar, "redirect_uris" text not null, "grant_types" text not null, "revoked" tinyint(1) not null, "created_at" datetime, "updated_at" datetime, primary key ("id"));

CREATE TABLE "oauth_refresh_tokens" ("id" varchar not null, "access_token_id" varchar not null, "revoked" tinyint(1) not null, "expires_at" datetime, primary key ("id"));

CREATE TABLE "password_reset_tokens" ("email" varchar not null, "token" varchar not null, "created_at" datetime, primary key ("email"));

CREATE TABLE "payroll_cycles" ("id" integer primary key autoincrement not null, "start_date" date not null, "end_date" date not null, "planned_end_date" date not null, "closed_at" datetime, "closed_by" integer, "reason" varchar, "payroll_snapshot" text, "investor_snapshot" text, foreign key("closed_by") references "users"("id") on delete set null);

CREATE TABLE "payroll_period_rules" ("id" integer primary key autoincrement not null, "start_date" date not null, "original_end_date" date not null, "end_date" date not null, "next_end_date" date not null, "reason" varchar not null, "revision" integer not null default '1', "created_by" integer, "history" text not null, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, foreign key("created_by") references "users"("id") on delete set null);

CREATE TABLE "payroll_statuses" ("id" integer primary key autoincrement not null, "worker_name" varchar not null, "period" varchar not null, "status" varchar not null default ('belum'), "notes" text, "created_at" datetime, "updated_at" datetime, "payroll_cycle_id" integer, foreign key("payroll_cycle_id") references "payroll_cycles"("id") on delete restrict);

CREATE TABLE "payroll_write_locks" ("worker_key" varchar not null, primary key ("worker_key"));

CREATE TABLE "payslips" ("id" integer primary key autoincrement not null, "employee_name" varchar not null, "period" varchar not null, "total_logged_hours" double not null default ('0'), "total_approved_hours" double not null default ('0'), "total_thp" integer not null default ('0'), "bonus" integer not null default ('0'), "status" varchar not null default ('belum'), "file_path" varchar, "evidence_data" text, "created_at" datetime, "pending_carry_over_amount" integer not null default ('0'), "pending_carry_over_hours" double not null default ('0'), "pending_carry_over_data" text, "is_locked" tinyint(1) not null default ('0'), "active_key" varchar, "superseded_by_id" integer, "superseded_at" datetime, "superseded_by_user_id" integer, "payroll_cycle_id" integer, foreign key("superseded_by_id") references "payslips"("id") on delete restrict on update no action, foreign key("payroll_cycle_id") references "payroll_cycles"("id") on delete restrict);

CREATE TABLE "record_streak_days" ("id" integer primary key autoincrement not null, "contributor_id" integer not null, "work_date" date not null, "schedule_snapshot" text not null, "deadline_at" datetime not null, "target_minutes" integer not null, "rule_version" integer not null default '1', "status" varchar not null default 'open', "reason" varchar, "attendance_id" integer, "verified_minutes" numeric not null default '0', "evidence_ids" text, "manual_report_id" integer, "manual_report_revision" integer, "verified_by" integer, "verified_at" datetime, "celebrated_at" datetime, "created_at" datetime, "updated_at" datetime);

CREATE TABLE "recording_owner_confirmations" ("id" integer primary key autoincrement not null, "record_id" varchar not null, "contributor_id" integer not null, "admin_id" integer not null, "report_id" integer not null, "work_date" date not null, "evidence" text not null, "created_at" datetime not null);

CREATE TABLE "report_task_options" ("id" integer primary key autoincrement not null, "title" varchar not null, "normalized_key" varchar not null, "created_at" datetime not null);

CREATE TABLE "report_task_translations" ("normalized_key" varchar not null, "source_title" varchar not null, "label" varchar not null, "keywords" text not null, "updated_by" integer not null, "created_at" datetime, "updated_at" datetime, primary key ("normalized_key"));

CREATE TABLE "sessions" ("id" varchar not null, "user_id" integer, "ip_address" varchar, "user_agent" text, "payload" text not null, "last_activity" integer not null, primary key ("id"));

CREATE TABLE "shift_days" ("id" integer primary key autoincrement not null, "work_date" date not null, "config" text not null, "revision" integer not null default '1', "created_at" datetime, "updated_at" datetime);

CREATE TABLE "shift_settings" ("id" integer primary key autoincrement not null, "setting_key" varchar not null, "setting_value" text not null, "updated_at" datetime);

CREATE TABLE "studio_accounts" ("id" integer primary key autoincrement not null, "email" varchar not null, "name" varchar not null, "active" tinyint(1) not null default '1', "participant_id" varchar, "created_at" datetime, "updated_at" datetime, "robotics_1618_registered_at" datetime);

CREATE TABLE "studio_devices" ("id" integer primary key autoincrement not null, "key" varchar not null, "label" varchar not null, "created_at" datetime, "updated_at" datetime);

CREATE TABLE "studio_recordings" ("record_id" varchar not null, "participant_email" varchar not null, "task_title" varchar, "recorded_utc" varchar, "recorded_at" datetime, "duration_sec" double not null default '0', "duration_min" double not null default '0', "billable_min" double not null default '0', "rejected_min" double not null default '0', "pending_min" double not null default '0', "deferred_min" double not null default '0', "processing_status" varchar, "billable_status" varchar, "reviewed_utc" varchar, "reconciliation" varchar, "assigned_contributor_id" integer, "assigned_worker_name" varchar, "manual_payment_status" varchar not null default 'Belum Rekap', "notes" text, "assigned_at" datetime, "last_synced_at" datetime, "createdAt" datetime, "updatedAt" datetime, "atlas_synced_at" datetime, "robotics_1618_synced_at" datetime, "prev_billable_min" numeric, "prev_rejected_min" numeric, "qc_changed_at" datetime, primary key ("record_id"));

CREATE TABLE "users" ("id" integer primary key autoincrement not null, "name" varchar not null, "email" varchar not null, "email_verified_at" datetime, "password" varchar not null, "remember_token" varchar, "created_at" datetime, "updated_at" datetime, "role" varchar not null default 'contributor', "contributor_id" integer, "is_active" tinyint(1) not null default '1', "account_version" integer not null default '1');

CREATE INDEX "admin_notes_is_completed_index" on "admin_notes" ("is_completed");

CREATE INDEX "admin_notes_is_pinned_created_at_index" on "admin_notes" ("is_pinned", "created_at");

CREATE INDEX "admin_notes_is_pinned_index" on "admin_notes" ("is_pinned");

CREATE INDEX "admin_notes_note_date_index" on "admin_notes" ("note_date");

CREATE INDEX "admin_notes_note_date_is_completed_index" on "admin_notes" ("note_date", "is_completed");

CREATE INDEX "attendances_contributor_id_index" on "attendances" ("contributor_id");

CREATE INDEX "attendances_user_id_index" on "attendances" ("user_id");

CREATE UNIQUE INDEX "attendances_user_id_work_date_unique" on "attendances" ("user_id", "work_date");

CREATE INDEX "attendances_work_date_index" on "attendances" ("work_date");

CREATE INDEX "cache_expiration_index" on "cache" ("expiration");

CREATE INDEX "cache_locks_expiration_index" on "cache_locks" ("expiration");

CREATE INDEX "contributors_email_index" on "contributors" ("email");

CREATE INDEX "contributors_nama_index" on "contributors" ("nama");

CREATE INDEX "daily_work_reports_contributor_id_index" on "daily_work_reports" ("contributor_id");

CREATE INDEX "daily_work_reports_user_id_index" on "daily_work_reports" ("user_id");

CREATE INDEX "daily_work_reports_user_id_work_date_index" on "daily_work_reports" ("user_id", "work_date");

CREATE INDEX "daily_work_reports_work_date_index" on "daily_work_reports" ("work_date");

CREATE INDEX "device_accounts_email_index" on "device_accounts" ("email");

CREATE INDEX "device_accounts_is_active_index" on "device_accounts" ("is_active");

CREATE INDEX "device_accounts_kamerakita_partner_id_index" on "device_accounts" ("kamerakita_partner_id");

CREATE UNIQUE INDEX "device_accounts_phone_key_email_unique" on "device_accounts" ("phone_key", "email");

CREATE INDEX "device_accounts_phone_key_index" on "device_accounts" ("phone_key");

CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs" ("uuid");

CREATE UNIQUE INDEX "investor_device_contracts_device_code_unique" on "investor_device_contracts" ("device_code");

CREATE INDEX "investor_device_contracts_device_key_index" on "investor_device_contracts" ("device_key");

CREATE UNIQUE INDEX "investor_payouts_investor_id_period_id_unique" on "investor_payouts" ("investor_id", "period_id");

CREATE UNIQUE INDEX "investors_code_unique" on "investors" ("code");

CREATE UNIQUE INDEX "investors_user_id_unique" on "investors" ("user_id");

CREATE INDEX "jobs_queue_index" on "jobs" ("queue");

CREATE UNIQUE INDEX "mcp_connections_token_hash_unique" on "mcp_connections" ("token_hash");

CREATE INDEX "mcp_connections_user_id_revoked_at_index" on "mcp_connections" ("user_id", "revoked_at");

CREATE INDEX "mcp_tool_calls_created_at_index" on "mcp_tool_calls" ("created_at");

CREATE INDEX "mcp_tool_calls_mcp_connection_id_index" on "mcp_tool_calls" ("mcp_connection_id");

CREATE INDEX "mcp_tool_calls_tool_name_index" on "mcp_tool_calls" ("tool_name");

CREATE INDEX "mcp_tool_calls_trace_id_index" on "mcp_tool_calls" ("trace_id");

CREATE INDEX "mcp_tool_calls_user_id_index" on "mcp_tool_calls" ("user_id");

CREATE INDEX "oauth_access_tokens_user_id_index" on "oauth_access_tokens" ("user_id");

CREATE INDEX "oauth_auth_codes_user_id_index" on "oauth_auth_codes" ("user_id");

CREATE INDEX "oauth_clients_owner_type_owner_id_index" on "oauth_clients" ("owner_type", "owner_id");

CREATE INDEX "oauth_refresh_tokens_access_token_id_index" on "oauth_refresh_tokens" ("access_token_id");

CREATE UNIQUE INDEX "payroll_cycles_end_date_unique" on "payroll_cycles" ("end_date");

CREATE UNIQUE INDEX "payroll_cycles_start_date_unique" on "payroll_cycles" ("start_date");

CREATE INDEX "payroll_period_rules_next_end_date_index" on "payroll_period_rules" ("next_end_date");

CREATE INDEX "payroll_period_rules_start_date_index" on "payroll_period_rules" ("start_date");

CREATE UNIQUE INDEX "payroll_statuses_worker_name_period_unique" on "payroll_statuses" ("worker_name", "period");

CREATE UNIQUE INDEX "payslips_active_key_unique" on "payslips" ("active_key");

CREATE INDEX "payslips_employee_name_period_index" on "payslips" ("employee_name", "period");

CREATE INDEX "payslips_period_idx" on "payslips" ("period");

CREATE INDEX "record_streak_days_contributor_id_index" on "record_streak_days" ("contributor_id");

CREATE UNIQUE INDEX "record_streak_days_contributor_id_work_date_unique" on "record_streak_days" ("contributor_id", "work_date");

CREATE INDEX "recording_owner_confirmations_contributor_id_index" on "recording_owner_confirmations" ("contributor_id");

CREATE INDEX "recording_owner_confirmations_record_id_index" on "recording_owner_confirmations" ("record_id");

CREATE INDEX "recording_owner_confirmations_report_id_index" on "recording_owner_confirmations" ("report_id");

CREATE UNIQUE INDEX "report_task_options_normalized_key_unique" on "report_task_options" ("normalized_key");

CREATE INDEX "sessions_last_activity_index" on "sessions" ("last_activity");

CREATE INDEX "sessions_user_id_index" on "sessions" ("user_id");

CREATE UNIQUE INDEX "shift_days_work_date_unique" on "shift_days" ("work_date");

CREATE UNIQUE INDEX "shift_settings_setting_key_unique" on "shift_settings" ("setting_key");

CREATE UNIQUE INDEX "studio_accounts_email_unique" on "studio_accounts" ("email");

CREATE UNIQUE INDEX "studio_devices_key_unique" on "studio_devices" ("key");

CREATE INDEX "studio_recordings_assigned_contributor_id_index" on "studio_recordings" ("assigned_contributor_id");

CREATE INDEX "studio_recordings_assigned_worker_name_index" on "studio_recordings" ("assigned_worker_name");

CREATE INDEX "studio_recordings_manual_payment_status_index" on "studio_recordings" ("manual_payment_status");

CREATE INDEX "studio_recordings_participant_email_index" on "studio_recordings" ("participant_email");

CREATE INDEX "studio_recordings_qc_changed_at_index" on "studio_recordings" ("qc_changed_at");

CREATE INDEX "studio_recordings_recorded_at_index" on "studio_recordings" ("recorded_at");

CREATE INDEX "studio_recordings_recorded_billable_idx" on "studio_recordings" ("recorded_at", "billable_min");

CREATE INDEX "studio_recordings_recorded_email_idx" on "studio_recordings" ("recorded_at", "participant_email");

CREATE UNIQUE INDEX "users_contributor_id_unique" on "users" ("contributor_id");

CREATE UNIQUE INDEX "users_email_unique" on "users" ("email");
