# Aula Segura

**English** · [Español](README.es.md)

Aula Segura is a mandatory **cybersecurity and secure-workplace training** platform that people complete before they are granted access to systems. It issues verifiable certificates, connects to **Microsoft Entra ID** and ships hardened by default: MFA, least-privilege roles, sealed evidence, encrypted backups, auditing and an automated security check.

It is built on **Moodle 5.3 LTS** (security support until October 2029) with its own plugins on top. They add what Moodle lacks: tamper-sealed certificates with public verification, completion notices sent by the learners themselves, repeat and expiry rules, an admin dashboard, a course builder and importer, a black-and-white theme with light and dark modes, and syslog auditing.

![Sign-in page with the organisation's logo](docs/capturas/01-acceso.png)

<table>
  <tr>
    <td width="50%"><img src="docs/capturas/02-mi-formacion.png" alt="My training, light mode"></td>
    <td width="50%"><img src="docs/capturas/06-mi-formacion-oscuro.png" alt="My training, dark mode"></td>
  </tr>
  <tr>
    <td align="center"><em>My training: assigned courses, progress and certificates</em></td>
    <td align="center"><em>The same page in dark mode</em></td>
  </tr>
</table>

## Contents

- [Features](#features)
- [Screenshots](#screenshots)
- [Requirements](#requirements)
- [Installation](#installation)
- [After installing](#after-installing)
- [Appearance and branding](#appearance-and-branding)
- [Languages](#languages)
- [Creating courses](#creating-courses)
- [Included courses](#included-courses)
- [Day-to-day operation](#day-to-day-operation)
- [Trying it without Entra ID](#trying-it-without-entra-id)
- [Documentation](#documentation)
- [Repository layout](#repository-layout)
- [License](#license)

## Features

**For learners**
- Sign in with the corporate Microsoft 365 account, with MFA enforced by Conditional Access. There are no local passwords for staff.
- **My training** lists the courses that apply to each person, with their status, progress and certificates.
- Courses last 30 to 60 minutes. Lessons unlock in order and can hold text, images, video, audio and PDF. A final assessment has a pass mark.
- Passing a course issues a **PDF certificate** with a code and a verification QR code.
- When a course requires it, learners **notify the completion themselves** to the department that grants the access or to their manager, by email with the PDF attached. The platform never grants access or changes AD groups.
- A passed course **cannot be repeated** unless it is marked as repeatable. Repeatable courses can expire (for example after 12 months) and be renewed.
- Each person chooses **Spanish or English** and **light, dark or automatic** mode. Both choices are saved in their profile.

**For administrators and training managers**
- A training panel with a side menu: a home page with what needs attention, a **course catalogue** showing every course, its state (published, hidden, archived, not configured) and who it is published to, and a page per course (pencil icon) for its audience, people, settings, content and history.
- Users with search, filters (department, status, course, account type), grouping, paging, reminders and manual enrolment in bulk, and CSV/Excel export. Certificates (search, download, revocation with a reason), sent notices and training managers.
- Four ways to create a course: Moodle's own tools, the **Create course wizard** (no Markdown needed), a simple **package** (`curso.md` + `media/`) uploaded through the web or the command line, or an AI assistant working from a template.
- **Bilingual courses**: one course can carry Spanish and English content, and each learner sees their own language.
- Import with a **preview** before anything is created, and **export** of any managed course as a package.
- Automatic assignment by audience: everyone, voluntary, or by department (taken from Entra ID), and by account type per course. New or changed accounts are enrolled at once.
- A **Training manager** role kept separate from the system administrator.
- An **Appearance** page to upload the logo, compact logo, favicon and sign-in image, and to set the main colour, accent colour, default colour mode and texts.

**For operations and security**
- A visual installer for Ubuntu Server 24.04 LTS. It checks every dependency before it changes anything, shows a 16-step progress bar, summarises what it will install and asks for confirmation.
- A **local security account** with a random 32-character password and **mandatory TOTP**, the organisation's HTTPS certificate (PEM or PFX, validated), hardening, auditing, encrypted and signed backups and a firewall.
- Sessions close after 1 hour of inactivity by default (30 min to 4 h, set by the administrator), with a limit on simultaneous sessions, a **My devices** page where each person sees their sign-ins of the last 90 days and can close sessions, and a mandatory privacy notice with the data protection officer's contact.
- SSH hardened without locking anyone out (passwords are only turned off when an admin account has a key) and optionally limited to the admin network (`SSH_ORIGEN`).
- The `aulasegura` command handles status, security control checks (including Moodle's own security report), backup and restore (or an external backup tool), updates with a rollback snapshot, checks and automatic rollback, administrator-pinned Moodle versions, managers, appearance, languages, HTTPS certificate renewal and acceptance tests.
- Every security measure, how it is checked and the evidence it leaves: [docs/seguridad.md](docs/seguridad.md) (Spanish).

## Screenshots

| | |
|---|---|
| ![Lesson](docs/capturas/03-leccion.png) | ![Lesson in English](docs/capturas/08-lesson-en.png) |
| A lesson, with the course outline | The same lesson for a learner who chose English |
| ![Dashboard](docs/capturas/10-panel-resumen.png) | ![Dashboard in dark mode](docs/capturas/18-panel-oscuro.png) |
| Training dashboard | Dashboard in dark mode |
| ![Users](docs/capturas/11-panel-usuarios.png) | ![Certificates](docs/capturas/13-panel-certificados.png) |
| Users and their status per course | Issued certificates |
| ![Create course wizard](docs/capturas/15-crear-curso.png) | ![Import with preview](docs/capturas/16-importar.png) |
| Create course wizard | Import a package, with a preview first |
| ![Appearance](docs/capturas/17-apariencia.png) | ![Certificate verification](docs/capturas/04-verificacion.png) |
| Appearance: logos, colours, mode and texts | Public certificate verification |

<p align="center">
  <img src="docs/capturas/09-movil.png" alt="Mobile, light mode" width="260">
  &nbsp;&nbsp;
  <img src="docs/capturas/09-movil-oscuro.png" alt="Mobile, dark mode" width="260">
</p>

<details>
<summary>More screenshots</summary>

| | |
|---|---|
| ![Sign-in page in dark mode](docs/capturas/05-acceso-oscuro.png) | Sign-in page in dark mode |
| ![My training in English](docs/capturas/07-my-training-en.png) | My training in English |
| ![One user's training record](docs/capturas/12-panel-usuario.png) | One user's training record |
| ![Managed courses](docs/capturas/14-panel-cursos.png) | Managed courses |
| ![Course created with the wizard](docs/capturas/19-curso-creado.png) | Course created with the wizard |
| ![PDF certificate](docs/capturas/certificado.png) | PDF certificate |

</details>

<details>
<summary>Before and after the redesign</summary>

| Before | After |
|---|---|
| ![Before](docs/capturas/antes/mi-formacion.png) | ![After](docs/capturas/02-mi-formacion.png) |
| ![Before](docs/capturas/antes/panel-resumen.png) | ![After](docs/capturas/10-panel-resumen.png) |

</details>

## Requirements

- **Ubuntu Server 24.04 LTS** (x86_64 or aarch64), a minimal fresh installation, with root access. Ubuntu 26.04 is not supported for now: it only ships PHP 8.5, which Moodle 5.3 does not support yet, so the pre-flight check stops there.
- 2 vCPU, 4 GB RAM and 20 GB free disk as a minimum; 4 vCPU, 8 GB RAM and 50 GB or more if courses carry many videos.
- A DNS name for the platform (for example `formacion.example.org`) and, for production, an HTTPS certificate for it.
- Outbound HTTPS during installation to `github.com`, `download.moodle.org`, `packaging.moodle.org`, `apt.postgresql.org` and `www.postgresql.org`, plus the Ubuntu mirrors. With Entra ID, also `login.microsoftonline.com` and `graph.microsoft.com`. Offline installation is supported with `--fuentes`.
- Optional: an SMTP server for notices and a Microsoft Entra ID tenant for single sign-on.

The installer checks all of this for you before it changes anything.

## Installation

Install a published release, not `main`: `main` holds work that has not been released yet. These commands clone the latest release from [Releases](https://github.com/THRaven426/aulasegura/releases/latest):

```bash
VERSION=$(basename "$(curl -fsSLI -o /dev/null -w '%{url_effective}' https://github.com/THRaven426/aulasegura/releases/latest)")
git clone --depth 1 --branch "$VERSION" https://github.com/THRaven426/aulasegura.git
cd aulasegura
sudo ./instalar.sh --comprobar   # optional: check requirements only, changes nothing
sudo ./instalar.sh
```

To install a specific version, put its tag instead (for example `git clone --branch v1.1.0 --depth 1 ...`). If the copy is not a release, the pre-flight check warns about it.

The site uses ports 443 (HTTPS) and 80 (redirects to HTTPS) by default. If they are taken, the installer asks for others (`PUERTO_HTTPS` and `PUERTO_HTTP` in an answer file); with an HTTPS port other than 443 the address becomes `https://name:port/`.

The installer is in Spanish. It works in 16 steps:

1. **Pre-flight check**: Aula Segura version (release or development), operating system, memory, disk, packages and versions, ports, DNS and network access. Anything that blocks the installation is shown in red and nothing is changed.
2. **Questions**: organisation, appearance (colour, mode, logo and images, sign-in texts), languages, the local security account, privacy (DPO contact and your own policy), sessions, SSH access, SMTP, Entra ID, operations and the HTTPS certificate. Anything you skip can be set later.
3. **Summary and confirmation**: what it will install, which services and files it will touch, then it asks before going on.
4. to 15. Packages, configuration, HTTPS, database, Moodle and plugins, languages, web server, scheduled tasks, backups, auditing, firewall and the included courses. A progress bar and a spinner show what is running; the full log goes to `/var/log/aulasegura/instalacion.log`.
16. **Final verification**: PHP extensions, services, `nginx -t`, an HTTPS request to the site and the security control check.

<p align="center"><img src="docs/capturas/instalador-1-comprobacion.png" alt="Installer pre-flight check" width="720"></p>

<details>
<summary>Summary before installing, and final verification</summary>

<p align="center"><img src="docs/capturas/instalador-2-resumen.png" alt="Installer summary and confirmation" width="720"></p>
<p align="center"><img src="docs/capturas/instalador-3-final.png" alt="Installer final verification" width="720"></p>

</details>

Useful options:

| Option | What it does |
|---|---|
| `--comprobar` | Only checks requirements and dependencies. Exit code 0 means it can be installed. |
| `--config FILE` | Unattended installation from an answers file (see [aulasegura.conf.ejemplo](aulasegura.conf.ejemplo)). Implies `--si`. |
| `--si` | Skips the final confirmation. |
| `--fuentes DIR` | Installs without Internet from local copies of Moodle, the Microsoft plugins and the language packs. |
| `--sin-cursos` | Does not import the included courses. |
| `--sin-cortafuegos` | Does not configure ufw. |
| `--pruebas` | Allows installing without systemd, for test containers only. Without it, a host without systemd is refused. |

Full details are in [docs/instalacion.md](docs/instalacion.md) (Spanish).

## After installing

1. Sign in with the local security account (the credentials are in `/root/aulasegura-credenciales.txt`) and register its TOTP. It is required on first sign-in.
2. Register the application in Entra ID and create the Conditional Access policies: [docs/entra-id.md](docs/entra-id.md).
3. Name the training managers: `sudo aulasegura gestor --anadir person@example.org`.
4. Check the controls: `sudo aulasegura comprobar`.

## Appearance and branding

The default look is **black and white**, with a light mode, a dark mode, and an automatic mode that follows the device. Every person can switch modes from the sun/moon icon in the top bar.

The organisation's branding can be set in three places:

- **During installation**: the installer asks whether you want to load a logo, a sign-in image and a favicon (PNG, JPG or WebP, up to 5 MB), a main colour and an accent colour.
- **On the web**: *Training dashboard > Appearance* (site administrators). Upload or replace images, pick colours and edit the welcome text in Spanish and English and the footer text. Changes apply to everyone as soon as you save.
- **On the server**: `sudo aulasegura apariencia` asks the same questions as the installer.

Colours are validated, and in dark mode a lighter variant of the main colour is used automatically to keep contrast.

## Languages

The platform is available in **Spanish and English**, and more languages can be added with `sudo aulasegura idioma CODE` (for example `ca`, `gl`, `eu`).

- `IDIOMA` in `/etc/aulasegura/aulasegura.conf` is the default language and `IDIOMAS` (`es,en` by default) the list offered to users. The language selector also appears on the sign-in page.
- Each person picks their language in *User menu > Preferences > Preferred language*.
- Aula Segura's own pages (My training, dashboard, certificates, notices) are translated. Courses are shown in the learner's language when they have a translation, otherwise in their main language.
- The certificate PDF is generated in the language of whoever downloads it.

## Creating courses

| Method | Best for |
|---|---|
| **Create course wizard** (*Dashboard > Create course*) | Building a complete course from the browser: lessons with images, video, audio and PDF through the editor, a question bank with explanations, and an optional English translation of every field. |
| **Package** (`curso.md` + `media/`, optionally `curso.en.md`) | Reproducible courses kept under version control. Upload the `.zip` in *Dashboard > Import course*, review the preview, then import. Or run `sudo aulasegura importar-curso PATH`. |
| **AI assistant** | Give an AI the instructions in [docs/cursos-con-ia.md](docs/cursos-con-ia.md) and get a `curso.md` back to review and validate. |
| **Moodle's own tools** | For site administrators, when the other methods do not cover something. |

A template with examples can be downloaded from the import page or copied with `sudo aulasegura exportar-plantilla DIR`. Any managed course can be exported back as a package. Every import is validated first (header, duration, questions with a correct answer, existing files of an allowed type) and creates a new version without losing the previous one.

See [docs/cursos.md](docs/cursos.md) and [docs/formato-curso.md](docs/formato-curso.md) (Spanish).

## Included courses

| Code | Course | Duration | Validity | Languages |
|---|---|---|---|---|
| `CIB-VPN` | Safe use of the corporate VPN | 40 min | 12 months | es, en |
| `PUE-EQUIPOS` | Safe use of work devices and infrastructure | 50 min | 12 months | es, en |

Both are mandatory for all staff, repeatable once they expire, and require the learner to notify completion (to their manager in Entra ID; fixed recipients can be added in the dashboard).

## Day-to-day operation

```bash
sudo aulasegura estado          # platform and service summary
sudo aulasegura comprobar       # security control check
sudo aulasegura copia           # GPG-encrypted, signed backup
sudo aulasegura actualizar --simular  # what an update would change, without touching anything
sudo aulasegura actualizar      # update Moodle and plugins (snapshot, checks and automatic rollback)
sudo aulasegura actualizar --deshacer  # roll back to the latest snapshot
sudo aulasegura versiones disponibles  # newer Moodle and Microsoft plugin releases
sudo aulasegura versiones fijar moodle v5.3.3  # pin the version "actualizar" installs
sudo aulasegura apariencia      # colours, mode, logo, images and texts
sudo aulasegura idioma en ca    # install or update language packs
sudo aulasegura prueba          # automated acceptance test
sudo aulasegura ayuda           # every command
```

See [docs/operacion.md](docs/operacion.md) (Spanish).

## Trying it without Entra ID

Entra ID is needed in production, but not to evaluate the platform. For a test VM, install normally and leave Entra ID for later, then allow local accounts by setting `AUDIENCIA_AUTH="oidc,manual"` in `/etc/aulasegura/aulasegura.conf` and running `sudo aulasegura configurar`. Local users created by hand then get courses assigned like any other learner. Details in [docs/instalacion.md](docs/instalacion.md#probar-sin-entra-id).

## Documentation

All documents are in Spanish.

| Document | Contents |
|---|---|
| [docs/manual/](docs/manual/README.md) | **User manual**: what to prepare before installing, the training panel, courses, people, certificates, settings and FAQ |
| [docs/instalacion.md](docs/instalacion.md) | Requirements, interactive, unattended and offline installation, what it configures |
| [docs/entra-id.md](docs/entra-id.md) | Entra ID application, permissions, Conditional Access, sync |
| [docs/cursos.md](docs/cursos.md) | Creating and maintaining courses (wizard, package, AI), languages, rules and versions |
| [docs/formato-curso.md](docs/formato-curso.md) | `curso.md` format reference, including translations |
| [docs/cursos-con-ia.md](docs/cursos-con-ia.md) | Ready-made instructions for asking an AI to write a course |
| [docs/operacion.md](docs/operacion.md) | Daily use, the `aulasegura` command, backups, updates, incidents |
| [docs/seguridad.md](docs/seguridad.md) | Security measures, automated checks, evidence and secure development practices |
| [docs/arquitectura.md](docs/arquitectura.md) | Components, data processed, flows |
| [CHANGELOG.md](CHANGELOG.md) | Changes in each version and how to upgrade |
| [SECURITY.md](SECURITY.md) | How to report a vulnerability privately |

## Repository layout

```
instalar.sh                    installer
aulasegura.conf.ejemplo        answers file for unattended installation
sistema/                       aulasegura command, shared library and templates (nginx, PHP, systemd, auditing)
plugins/local_aulasegura       main Moodle plugin (My training, dashboard, certificates, course builder and importer)
plugins/theme_aulasegura       black-and-white theme with light/dark modes and corporate branding
plugins/quizaccess_aulasegura  assessment access rule (no repeating a passed course)
cursos/                        included courses and the course template
entra/                         Entra ID registration script
pruebas/aceptacion.php         automated acceptance test
pruebas/sistema/               installer and shared-library tests (bash pruebas/sistema/probar.sh)
docs/                          documentation and screenshots
```

## License

GPL-3.0-or-later, like Moodle. See [LICENSE](LICENSE).
