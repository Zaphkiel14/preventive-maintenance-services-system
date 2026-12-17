# Graph Report - preventive-maintenance-services-system  (2026-12-17)

## Corpus Check
- 95 files · ~20,194 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 17, .example 1, .neon 1)

## Summary
- 450 nodes · 517 edges · 63 communities (15 shown, 48 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS · INFERRED: 2 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- PasswordValidationRules
- composer.json
- User
- package.json
- Illuminate\Database\Schema\Blueprint
- datetime-picker.js
- FortifyServiceProvider
- with
- FortifyServiceProvider.php
- PasswordResetTest.php
- require
- require-dev
- updates
- TelescopeServiceProvider.php
- Running an Agent Team
- Unreleased
- profile.blade.php
- Controller.php
- header.blade.php
- sidebar.blade.php
- card.blade.php
- simple.blade.php
- split.blade.php
- appearance.blade.php
- security.blade.php

## God Nodes (most connected - your core abstractions)
1. `User` - 20 edges
2. `require` - 14 edges
3. `require-dev` - 13 edges
4. `scripts` - 13 edges
5. `PasswordValidationRules` - 9 edges
6. `FortifyServiceProvider` - 9 edges
7. `Profile` - 7 edges
8. `Security` - 7 edges
9. `AppServiceProvider` - 7 edges
10. `updates` - 6 edges

## Surprising Connections (you probably didn't know these)
- `{closure#2}()` --references--> `User`  [EXTRACTED]
  app/Providers/TelescopeServiceProvider.php → app/Models/User.php
- `ResetUserPassword` --mixes_in--> `PasswordValidationRules`  [EXTRACTED]
  app/Actions/Fortify/ResetUserPassword.php → app/Concerns/PasswordValidationRules.php
- `DeleteUserForm` --mixes_in--> `PasswordValidationRules`  [EXTRACTED]
  app/Livewire/Settings/DeleteUserForm.php → app/Concerns/PasswordValidationRules.php
- `Security` --mixes_in--> `PasswordValidationRules`  [EXTRACTED]
  app/Livewire/Settings/Security.php → app/Concerns/PasswordValidationRules.php
- `Profile` --mixes_in--> `ProfileValidationRules`  [EXTRACTED]
  app/Livewire/Settings/Profile.php → app/Concerns/ProfileValidationRules.php

## Import Cycles
- None detected.

## Communities (63 total, 48 thin omitted)

### Community 0 - "PasswordValidationRules"
Cohesion: 0.08
Nodes (8): ResetUserPassword, PasswordValidationRules, ProfileValidationRules, Logout, Appearance, DeleteUserForm, Profile, Security

### Community 1 - "composer.json"
Cohesion: 0.05
Nodes (41): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+33 more)

### Community 2 - "User"
Cohesion: 0.06
Nodes (3): User, UserFactory, DatabaseSeeder

### Community 3 - "package.json"
Cohesion: 0.08
Nodes (33): dependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.7, @tailwindcss/vite@^4.1.11, vite@npm:@voidzero-dev/vite-plus-core@8.4.0, vite-plus@1.9.0, devDependencies (+25 more)

### Community 4 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.13
Nodes (14): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}() (+6 more)

### Community 5 - "datetime-picker.js"
Cohesion: 0.14
Nodes (17): register(), registerConfirmDialog(), addDays(), bound(), dateKey(), datetimePicker(), formatValue(), monthGrid() (+9 more)

### Community 6 - "FortifyServiceProvider"
Cohesion: 0.11
Nodes (3): AppServiceProvider, {closure#1}(), FortifyServiceProvider

### Community 7 - "with"
Cohesion: 0.10
Nodes (20): runs-on, steps, jobs, ci, name, on, pull_request, push (+12 more)

### Community 8 - "FortifyServiceProvider.php"
Cohesion: 0.13
Nodes (5): {closure#5}(), {closure#6}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 11 - "require"
Cohesion: 0.14
Nodes (14): require, barryvdh/laravel-dompdf, laravel/chisel, laravel/fortify, laravel/framework, laravel/sanctum, laravel/telescope, laravel/tinker (+6 more)

### Community 12 - "require-dev"
Cohesion: 0.15
Nodes (13): require-dev, fakerphp/faker, fruitcake/laravel-debugbar, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint (+5 more)

### Community 13 - "updates"
Cohesion: 0.17
Nodes (11): default-days, patterns, github-actions, interval, updates, cooldown, directory, groups (+3 more)

### Community 14 - "TelescopeServiceProvider.php"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#2}(), TelescopeServiceProvider

### Community 15 - "Running an Agent Team"
Cohesion: 0.22
Nodes (8): Driving the team, Enable it, Limitations, Onboarding, Playbook, Running an Agent Team, Team, subagent or neither?, Team Tips

### Community 16 - "Unreleased"
Cohesion: 0.40
Nodes (4): Added, Changed, Changelog, Unreleased

## Knowledge Gaps
- **9 isolated node(s):** `partials.head`, `partials.head`, `partials.head`, `partials.head`, `partials.head` (+4 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 238 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **48 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `PasswordValidationRules`, `FortifyServiceProvider`, `PasswordResetTest.php`, `ProfileUpdateTest.php`, `TelescopeServiceProvider.php`?**
  _High betweenness centrality (0.082) - this node is a cross-community bridge._
- **What connects `partials.head`, `partials.head`, `partials.head` to the rest of the system?**
  _9 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `PasswordValidationRules` be split into smaller, more focused modules?**
  _Cohesion score 0.07862679955703211 - nodes in this community are weakly interconnected._
- **Why does `PasswordValidationRules` connect `PasswordValidationRules` to `FortifyServiceProvider`?**
  _High betweenness centrality (0.017) - this node is a cross-community bridge._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.047619047619047616 - nodes in this community are weakly interconnected._
- **Why does `ResetUserPassword` connect `PasswordValidationRules` to `FortifyServiceProvider.php`?**
  _High betweenness centrality (0.014) - this node is a cross-community bridge._
- **Should `User` be split into smaller, more focused modules?**
  _Cohesion score 0.05975609756097561 - nodes in this community are weakly interconnected._