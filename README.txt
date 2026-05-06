# HemoTrack — Blood Bank Management System
## XAMPP Setup Guide

---

## Step 1 — Start XAMPP Services
Open XAMPP Control Panel → START both:
  ✅ Apache
  ✅ MySQL

---

## Step 2 — Import the Database (2 ways)

### Option A — Auto-create (Recommended)
Just open the site (Step 4) and the database + tables + sample data
are created AUTOMATICALLY by db.php. No manual import needed.

### Option B — Manual via phpMyAdmin
1. Go to: http://localhost/phpmyadmin
2. Click "New" → type: bloodbank_db → click Create
3. Click "Import" → Choose File → select database.sql → Go

---

## Step 3 — Copy Project Files

Copy the bloodbank folder to:
  C:\xampp\htdocs\bloodbank\

Your folder structure must be:
  C:\xampp\htdocs\bloodbank\
      index.html          ← Main Frontend Dashboard
      api.php             ← REST API Handler
      database.sql        ← SQL Schema + Sample Data
      dbviewer.php        ← Live Database Viewer
      README.txt          ← This file
      includes\
          db.php          ← Database Configuration

---

## Step 4 — Verify DB Settings (includes/db.php)

Default XAMPP settings are pre-filled:
  Host:     localhost
  Database: bloodbank_db
  User:     root
  Password: (empty — XAMPP default)

If you have a MySQL password, edit this line in includes/db.php:
  define('DB_PASSWORD', '');   ← add your password here

---

## Step 5 — Open the System

Go to: http://localhost/bloodbank/index.html

Database Viewer: http://localhost/bloodbank/dbviewer.php

---

## Features
  ✅ Dashboard with live blood stock + pending request counts
  ✅ Blood Inventory — all 8 blood groups with status indicators
  ✅ Donor Management — register, edit, delete donors
  ✅ Recipient Management — track patients and their hospitals
  ✅ Hospital Management — partner hospitals & collection centres
  ✅ Donation Tracking — record donations, update status
  ✅ Blood Request Workflow — submit → approve → fulfill
  ✅ Real-time stock auto-update on approvals and fulfillments
  ✅ Critical request alerting (badge count on sidebar)
  ✅ Live Database Viewer (dbviewer.php)

## Database Tables
  • blood_groups     — Lookup table for all 8 ABO+Rh types
  • hospitals        — Partner hospitals and blood banks
  • donors           — Registered blood donors
  • recipients       — Patients requiring blood
  • donations        — Blood donation records
  • inventory        — Real-time stock per blood group
  • blood_requests   — Requests with Pending/Approved/Fulfilled/Rejected workflow
