# CAR System User Manual

## Overview

This application is a Corrective Action Report (CAR) management system for tracking problems, assigning actions, and sending reminders until work is complete.

The main purpose is to:
- record CARs with investigation details
- assign corrective actions to employees
- track deadlines and status
- notify responsible parties by email
- keep an audit trail of activity

## Who Uses the System

There are three main user roles:

1. CAR Creator
   - creates CAR reports
   - assigns action owners
   - monitors progress and follow-ups

2. Action Owner
   - receives assigned corrective actions
   - updates timelines, status, and remarks
   - views assigned actions in the `My Actions` area

3. Administrator / Manager
   - manages user permissions
   - reviews activity logs
   - oversees CAR workflow and escalation

## Main Pages

### Dashboard

The dashboard is the system landing page after login. It provides quick access to:
- CAR request lists
- Assigned actions
- Reports and summary views

### CAR Requests

This is the core workflow page for creating and managing CARs.

Key actions on the CAR Requests page:
- View all CARs with search, filters, and sorting
- Create a new CAR report
- Edit existing CARs
- Open CAR detail pages to review actions and follow-ups

### My Actions

The `My Actions` page is for employees who have been assigned corrective actions.

Use this page to:
- see all actions assigned to you
- filter by timeline, status, or CAR category
- update action status, timeline, and remarks
- return to the CAR summary page for each action

### User Permissions

The permission management page allows administrators to create and update permission groups.

Typical actions:
- create permission profiles with name and status
- update a permission group
- delete a group if it is not assigned to users

This page determines who can view or edit CARs, user lists, activity logs, and other protected sections.

### Activity Logs

The activity log page shows system history for auditing purposes.

It records:
- who changed what
- what page or CAR was affected
- time of the action

Use this page to review recent changes and verify system activity.

## CAR Workflow

### 1. Create a CAR

When creating a CAR, the creator enters:
- issue date and incident date
- category and source
- customer or department details
- classification, findings, immediate actions, and root cause
- one or more corrective actions

Each corrective action includes:
- a description of the action
- an assigned action owner
- optional timeline, status, and remarks

After submission, the system generates a CAR number automatically, such as `2026-001`.

### 2. Assign Action Owners

Each corrective action is assigned to an employee. That employee becomes responsible for completing the work.

Assigned action owners receive email notifications when:
- a CAR is created and they are assigned
- a CAR is updated by the creator
- a new follow-up is added to the CAR

### 3. Action Owner Updates Work

Assigned employees update their actions from the `My Actions` page.

They can change:
- timeline date
- status (`open`, `in-progress`, `completed`, `overdue`)
- remarks

If the owner updates timelines or remarks, the CAR creator receives a notification.

### 4. Follow-ups and Completion

CARs may include follow-up items to confirm progress.

When all corrective actions are completed, the CAR creator receives a notification that the CAR is finished.

If a CAR is closed or cancelled, no further edits are allowed on that CAR.

## Status Definitions

Common statuses used in the system:

- `open` — CAR is active and under work
- `in-progress` — actions are underway
- `escalated` — the CAR requires special attention or additional follow-up
- `closed` — work is complete
- `cancel` — CAR has been cancelled and is no longer active

Action-level statuses include:
- `pending`
- `in-progress`
- `completed`
- `overdue`

## Email Notifications and Reminders

### Immediate notifications

The system sends emails when:
- a CAR is created and action owners are assigned
- action owners are notified of CAR updates
- follow-up items are added
- all corrective actions are completed
- action owners change timeline or remarks

### Scheduled reminders

There is also an automated reminder process that runs daily. It sends emails for:
- action owners on newly created CARs (day 1 to 3)
- action owners when a timeline is due or overdue
- CAR creators when actions have no timeline set
- action owners when they have actions without timelines for 3+ days

This ensures that open corrective actions receive follow-up attention.

## How to Use the System

### Creating a new CAR

1. Go to `CAR Requests`.
2. Click `Create New CAR`.
3. Fill in the required fields about the incident and findings.
4. Add one or more corrective actions.
5. Assign each action to an employee.
6. Submit the CAR.

### Managing an existing CAR

1. Open `CAR Requests`.
2. Use search and filters to find the CAR.
3. Click the CAR to view details.
4. Edit the CAR if you have permission.
5. Update follow-ups as work progresses.

### Working on assigned action items

1. Open `My Actions`.
2. Find your assigned actions.
3. Use filters to narrow by status, timeline, or CAR.
4. Select an action to update timeline, status, or remarks.
5. Save your changes.

### Reviewing activity

1. Open `Activity Logs`.
2. Search by user, action, or page.
3. Review what was changed and when.
4. Use this for auditing or verifying process updates.

## Maintenance Notes (Non-Technical)

If the system needs a refresh or the data does not appear correctly, these are common actions:
- clear application caches
- regenerate route files
- rebuild the frontend assets

If email reminders stop sending, ensure the scheduled reminder process is still running.

## Summary

This CAR system is designed to capture incident details, assign responsibility, monitor progress, and ensure follow-up through email reminders.

The main workflow is:
1. Create a CAR
2. Assign corrective actions
3. Action owners update their tasks
4. System sends status updates and reminders
5. Review completed CARs and activity logs

Use the pages for CAR requests, My Actions, user permissions, and activity logs to operate the system smoothly.