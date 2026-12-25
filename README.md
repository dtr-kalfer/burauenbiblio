# BurauenBiblio 📚🌴

[![License](https://img.shields.io/badge/license-GPL-blue)](LICENSE)
[![Third-Party Licenses](https://img.shields.io/badge/3rd_party_licenses-included-brightgreen)](CREDITS.md)
[![DOI](https://zenodo.org/badge/979103491.svg)](https://doi.org/10.5281/zenodo.20351658)

**English** | [Bahasa Indonesia](README.id.md)

## About the Project

**BurauenBiblio** is a derivative work of the original **OpenBiblio** library management system, modernized for PHP 8.3 environments and adapted to the operational needs of small libraries and educational institutions.

![BurauenBiblio system](./readme_assets/revised_burauenbiblio.webp)

The project focuses on improving the maintainability, security, compatibility, and functionality of the original OpenBiblio codebase while preserving its lightweight architecture.

Named in honor of Burauen, Leyte, Philippines, this project is maintained as an independent open-source initiative.

**Original OpenBiblio Authors:**
David Stevens, Joe Hagerty, Micah Stetson, and Fred LaPlante.

See [LICENSE](LICENSE) and `copyright.html` for original project attribution.

**BurauenBiblio Maintainer:** Ferdinand Tumulak

See [CHANGELOG.md](CHANGELOG.md) for development history and release updates.

---

## Project Status

BurauenBiblio is actively used at **Burauen Community College (BCC)** to support library cataloging, circulation, collection management, and internal library operations.

![BurauenBiblio Work In Progress](./readme_assets/burauenbiblio_in_progress02.webp)

> **Important – Previous Releases:** Earlier releases are retained for historical and development reference only and are not recommended for new installations. Please download and use the latest **v5.0 release** instead.

The institutional deployment currently manages thousands of bibliographic records and physical book volumes.

- [LibraryTechnology.org – Burauen Community College Library](https://librarytechnology.org/library/211849)
- [Philippine Academic Libraries Directory](https://librarytechnology.org/libraries/search.pl?Country=Philippines&Type=Academic)

### Development and Compatibility

- PHP 8.3 compatibility.
- Modernized legacy PHP components.
- Improved database operations and application security.
- Lightweight frontend enhancements using HTMX.
- Interactive reporting and visualization through Chart.js.
- Continued improvements to library workflows and maintainability.

**Note:** The public catalog interface (OPAC) is being separated into an independent project.

A dedicated repository, **BurauenBiblio OPAC**, will provide the public catalog searching feature.

- [Burauenbiblio OPAC] (https://github.com/dtr-kalfer/burauenbiblio-opac)

- [Burauenbiblio OPAC Live Demo](https://drjaypcabrera.burauen.cc)

---

## Core Features

### 1. Cataloging and Bibliographic Management

- Bibliographic record management and MARC field editing.
- Customizable MARC tag configuration.
- Philippine-compatible MARC tag entries.
- Card catalog generation and PDF printing.
- Collection management with configurable borrowing policies.
- Tagged Items Cart for reviewing records requiring metadata correction or quality control.
- Book and copy management utilities.

### 2. Circulation and Library Operations

- Book borrowing and returning workflows.
- Book and patron QR code generation.
- Batch QR code printing for book labels and patron identification.
- Booked Items Cart for managing reservation requests.
- Calendar management with configurable library operating days.
- Configurable overdue charges and borrowing restrictions.
- In-house book activity tracking.
- Library attendance recording.

### 3. Collection Analytics and Reporting

Interactive reports and visualizations powered by Chart.js.

- Collection growth analytics.
- Monthly circulation reports.
- Missing books and items reporting.
- Dewey Decimal Classification (DDC) statistics.
- Collection holdings summaries by copyright year.
- Top borrowed and most-viewed books.
- Daily in-house book activity.
- Library attendance statistics.

Selected reports support CSV and JSON exports for additional analysis and integration with other services.

### 4. Dewey Decimal Classification Tools

- Automated DDC classification mapping.
- Three-level subject classification analysis.
- Collection distribution by DDC category.
- Holdings summaries based on copyright year.
- Full collection dataset exports in CSV and JSON formats.

> DDC category descriptions are adapted from [Wikipedia](https://en.wikipedia.org/wiki/List_of_Dewey_Decimal_classes) under the [CC BY-SA 4.0 License](https://creativecommons.org/licenses/by-sa/4.0/)

These tools support collection assessment, acquisition planning, and institutional reporting.

### 5. Metadata Interoperability

![BurauenBiblio Metadata Retrieval Setup](./readme_assets/sru_provider_tested.webp)

BurauenBiblio supports external bibliographic metadata retrieval through:

- **SRU (Search/Retrieve via URL)** using MARCXML.
- **Z39.50** through the PHP/YAZ extension.
- Configurable SRU providers, including endpoint, version, record schema, CQL indexes, and request settings.

The system determines the appropriate retrieval protocol based on the configured provider.

Additional documentation:

- [How to add SRU providers](How%20to%20add%20SRU%20providers.md)
- [Installing YAZ in BurauenBiblio](how%20to%20install%20yaz%20into%20burauenbiblio%20container.md)
- [BurauenBiblio on XERJ Corpus Hub](https://hub.xerj.org/corpus/dtr-kalfer--burauenbiblio)

### 6. Administrative Utilities

- Thumbnail checking and missing-image identification.
- Orphaned bibliographic record cleanup.
- Database Migration Manager for applying schema updates.
- Customizable library collection settings.
- Internal task and calendar management.

The Database Migration Manager supports upgrading existing OpenBiblio databases. Always test migrations against a backup or staging database before production deployment.

---

## Security and Application Improvements

Security and maintainability are ongoing priorities in the modernization of BurauenBiblio.

Recent development work includes improvements to application-level security and the handling of sensitive configuration and user data.

### Database Security

- Improved SQL query handling and SQL injection mitigation.
- Greater use of parameterized database operations.
- Improved handling of database inputs and application requests.

### Authentication and Password Handling

- Improved password hashing and authentication-related handling.
- Continued attention to secure credential management and application access.

### Environment-Based Configuration

- Support for environment variables to separate application configuration from source code.
- Reduced reliance on hardcoded operational settings.
- Improved separation of development and production configurations.

### Centralized Photo Storage

Photo storage paths are centralized through the `OBIB_UPLOAD_DIR` global configuration constant.

This provides a consistent location for uploaded bibliographic images and allows the storage directory to be configured independently of application code.

### Photo Cache Management and Response Handling

Improvements to the bibliographic photo workflow include:

- Timestamp-based cache-busting filenames using the original filename and Unix timestamp.
- Improved thumbnail response handling after adding or updating photos.
- Better consistency between updated image files and their corresponding thumbnail references.
- Backward compatibility considerations for existing photo records.

An earlier issue involving the photo upload and update workflow was also corrected.

In `catalog/catalogServer.php`, the `addNewPhoto` and `updatePhoto` operations previously emitted an additional JSON response from a deletion operation before returning the actual image data. This resulted in malformed JSON responses and inconsistent frontend behavior.

The response handling was corrected to return the expected image data in a valid JSON response.

### Security Review

Recent security-focused development changes have undergone AI-assisted code review using two independent agents. Both reviews returned favorable safety assessments.

These reviews are part of the development validation process and should not be interpreted as a formal security certification or a guarantee that the application is free from vulnerabilities.

Security improvements and code review remain ongoing activities.

---

## Project Direction

BurauenBiblio is an ongoing effort to modernize and maintain the original OpenBiblio codebase.

Development priorities include:

- Improving application security and reliability.
- Refactoring legacy PHP components for maintainability.
- Strengthening database operations and data handling.
- Improving library workflows and administrative tools.
- Maintaining compatibility with modern PHP environments.
- Supporting interoperability with external library metadata services.
- Improving documentation and deployment practices.
- Improve and add different language support. (Currently supports Bahasa Indonesia)

The project continues to favor lightweight technologies and practical solutions suitable for small libraries and educational institutions, without introducing unnecessary frontend framework overhead.

---

## Installation

Please refer to:

📦 [Installation Guide](how_to_install.md)

📌 [Technical Notes](TECHNICAL_NOTE.md)

Before installing or upgrading an existing OpenBiblio deployment, ensure that you have a complete database and application backup.

Test database migrations and application changes in a separate environment before applying them to production.

---

## Attributions

BurauenBiblio incorporates several open-source libraries and resources:

| Library / Resource | Purpose | License |
|---|---|---|
| phpqrcode | QR code generation | LGPL |
| DejaVu Sans Mono | Numeric label font | SIL OFL 1.1 |
| HTMX | Dynamic server-driven UI | MIT |
| Chart.js | Data visualization | MIT |
| jsCalendar | Calendar interface | MIT |
| FPDF | PDF generation | Permissive |

See [CREDITS.md](CREDITS.md) and the `LICENSES/` directory for additional attribution and licensing information.

---

### Upcoming Development Updates

BurauenBiblio is currently undergoing a series of improvements and code refinements. Changes are being gradually integrated into the existing repository as development, testing, and review progress.

The upcoming updates will include security enhancements, code modernization, improved maintainability, and refinements to existing library workflows. Further details will be documented in the corresponding release notes and changelog.

## Security

For reporting security vulnerabilities, please refer to [SECURITY.md](SECURITY.md).

We appreciate the individuals who take the time to review BurauenBiblio, responsibly disclose security vulnerabilities, and help make the project safer.

**Special thanks to our security researchers:**

- **Bruno Coelho Moraes** – For independently identifying and responsibly reporting an authorization vulnerability.

And to others out there, we sincerely appreciate your contributions!


See [Security Acknowledgments](SECURITY_ACKNOWLEDGMENTS.md).

## Contributing and Supporting the Project

BurauenBiblio is an independent open-source modernization effort built upon the original OpenBiblio system.

Suggestions, bug reports, and code contributions are welcome.

If you find the project useful, consider supporting its continued development by:

- Reporting reproducible bugs and technical issues.
- Suggesting improvements to library workflows.
- Reviewing documentation.
- Contributing code improvements and fixes.

For security-related concerns, please avoid disclosing potentially exploitable vulnerabilities through public issue discussions. Use the repository's designated private vulnerability reporting channel when available.

---

**BurauenBiblio**  
*Modernizing an open-source library system for practical institutional use.*

