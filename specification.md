# SIM-PPM (Sistem Informasi Manajemen Program PPM) - Specification Document

## 1. Introduction

SIM-PPM (Sistem Informasi Manajemen Program PPM) is a web-based application designed to manage Penelitian dan Pengabdian kepada Masyarakat (Research and Community Service) programs in higher education institutions. The system streamlines the entire lifecycle of PPM projects from proposal submission to project completion and reporting.

## 2. Technical Architecture

### 2.1 Technology Stack

- **Backend**: PHP 8.1+ (Native PHP without framework)
- **Frontend**: HTML5, CSS3, JavaScript (Bootstrap 5.3.3)
- **Database**: MySQL 8+ / MariaDB 10.4+
- **Web Server**: Apache (XAMPP environment)
- **Security**: Session-based authentication, CSRF protection, Prepared statements

### 2.2 Project Structure

```
sim-ppm/
├── index.php (Front Controller & Mini Router)
├── config/
│   ├── config.php (Configuration settings)
│   └── db.php (Database connection)
├── lib/
│   ├── auth.php (Authentication functions)
│   ├── csrf.php (CSRF protection)
│   ├── flash.php (Flash message functions)
│   ├── helpers.php (Helper functions)
│   ├── listing.php
│   └── notify_tpl.php
├── partials/
│   ├── header.php
│   ├── navbar.php
│   └── footer.php
├── pages/
│   ├── auth/
│   ├── dashboard/
│   ├── error/
│   ├── export/
│   ├── jurusan/
│   ├── kegiatan/
│   ├── kontrak/
│   ├── laporan/
│   ├── master/
│   ├── monev/
│   ├── plag/
│   ├── prodi/
│   ├── proposal/
│   ├── report/
│   ├── seleksi/
│   ├── settings/
│   ├── skema/
│   ├── spj/
│   └── templates/
├── public/
│   ├── css/
│   └── js/
└── tools/
```

## 3. Database Schema

### 3.1 Core Tables

- **users**: User accounts with personal information
- **roles**: System roles (admin, manajer_skema, verifikator, reviewer, keuangan, pimpinan, dosen)
- **user_role**: User-role relationship
- **jurusan**: Academic departments
- **prodi**: Academic programs/degrees
- **kegiatan**: Activities/programs (e.g., PPM Internal 2025)
- **skema_hibah**: Funding schemes with limits and requirements
- **skema_kuota**: Quota settings per program/department
- **skema_rab_rule**: Budget rules per scheme

### 3.2 Proposal Management Tables

- **proposal**: Main proposal records with status tracking
- **proposal_anggota**: Team members (dosen/mahasiswa/mitra)
- **proposal_mitra**: Partners for proposals
- **rab_proposal**: Budget items per proposal
- **proposal_rab_item**: Additional budget items
- **proposal_file**: Supporting documents
- **proposal_status_log**: Status change history

### 3.3 Review and Selection Tables

- **penugasan_reviewer**: Assignment of proposals to reviewers
- **penilaian**: Review scores and recommendations
- **proposal_keputusan**: Final decision records

### 3.4 Contract and Financial Tables

- **kontrak**: Contract records
- **kontrak_termin**: Payment terms
- **pencairan**: Payment disbursements
- **spj**: Financial reports
- **spj_item**: Financial report items

### 3.5 Monitoring and Reporting Tables

- **monev_logbook**: Progress tracking
- **monev_laporan**: Progress reports
- **laporan_monev**: Monitoring reports
- **luaran_proposal**: Expected outcomes
- **luaran**: Actual outcomes

### 3.6 Supporting Tables

- **mitra**: Partner organizations
- **komponen_rab**: Budget categories
- **dokumen**: Document storage
- **notification_template**: Notification templates
- **audit_log**: Audit trail
- **plagiarism_check**: Plagiarism check records

## 4. User Roles and Permissions

### 4.1 System Roles

- **Admin**: Full system access, manage users and settings
- **Manajer Skema**: Manage schemes, review proposals, handle contracts
- **Verifikator**: Administrative verification, assign reviewers
- **Reviewer**: Review proposals and provide scores
- **Keuangan**: Handle financial aspects, disbursements, SPJ validation
- **Pimpinan**: Access to reports and dashboard
- **Dosen**: Submit and manage own proposals

### 4.2 Role-Based Access Control

- Role assignments stored in `user_role` table
- RBAC implemented via `has_role()` helper function
- Granular permissions for each system function
- Proposal access control based on proposal ownership and status

## 5. Core Functional Modules

### 5.1 Master Data Management

- **Jurusan Management**: Create, edit, and delete academic departments
- **Prodi Management**: Create, edit, and delete programs
- **Kegiatan Management**: Define activities/program years
- **Skema Management**: Configure funding schemes with rules and quotas
- **Mitra Management**: Maintain partner organization database

### 5.2 Proposal Management

- **Multi-step Workflow**: Proposal creation through 4 steps
  1. Proposal identification and basic information
  2. Team member management
  3. Partner selection and management
  4. Budget preparation (RAB)
- **RAB Editor**: Budget planning with validation against scheme rules
- **Mass Import/Export**: Bulk operations for RAB items
- **Document Management**: Upload and manage supporting documents
- **Plagiarism Check**: Integration for proposal originality verification

### 5.3 Review and Selection Process

- **Administrative Verification**: Check proposal completeness and compliance
- **Reviewer Assignment**: Automatically suggest and manually assign reviewers
- **Review Process**: Reviewers evaluate proposals and provide scores
- **Pleno Decision**: Final decision making with multiple options
- **Notification System**: Automatic notifications for status changes

### 5.4 Contract and Financial Management

- **Contract Creation**: Convert accepted proposals to contracts
- **Payment Terms**: Define payment schedule and amounts
- **Disbursement**: Process payments with documentation
- **SPJ Management**: Financial reporting and validation
- **Reconciliation**: Track spending against approved budget

### 5.5 Monitoring and Evaluation

- **Logbook**: Progress tracking with regular updates
- **Progress Reports**: Periodic reporting (kemajuan and akhir)
- **Monev Dashboard**: Progress visualization and tracking
- **Outcome Tracking**: Record and verify expected outcomes

### 5.6 Reporting and Analytics

- **Executive Dashboard**: Overview of key metrics and indicators
- **Financial Reports**: Budget utilization and spending analysis
- **Progress Reports**: Detailed project status
- **Export Functionality**: CSV/Excel exports for analysis
- **Reconciliation Reports**: Financial tracking and validation

## 6. Business Workflows

### 6.1 Proposal Submission Workflow

1. **Draft Creation**: Dosen creates proposal draft
2. **Team Building**: Add team members and partners
3. **Budget Planning**: Create detailed budget
4. **Submission**: Submit to system for review
5. **Administrative Verification**: Check completeness and compliance
6. **Review Assignment**: Assign reviewers based on expertise
7. **Review Process**: Reviewers evaluate and score
8. **Decision Making**: Pleno makes final decision
9. **Contract Creation**: Accepted proposals become contracts
10. **Implementation**: Project execution and monitoring
11. **Completion**: Final reporting and outcome verification

### 6.2 Financial Workflow

1. **Budget Approval**: Approved total project budget
2. **Contract Creation**: Convert accepted proposal to contract
3. **Payment Terms**: Define payment schedule (e.g., 70%-30%)
4. **Disbursement Request**: Submit request with documentation
5. **Financial Review**: Keuangan validates documentation
6. **Payment Processing**: Process payment to recipient
7. **SPJ Submission**: Submit financial reports with receipts
8. **Reconciliation**: Match expenditures to budget items

## 7. Security Features

### 7.1 Authentication

- Email/password authentication
- Session-based login system
- Role-based access control
- CSRF token protection on all forms
- Password hashing for security

### 7.2 Authorization

- Role-based permissions
- Proposal ownership controls
- Department/program level restrictions
- Sensitive data protection
- Audit logging of important actions

### 7.3 Input Validation

- Server-side validation on all inputs
- Prepared statements to prevent SQL injection
- Output escaping to prevent XSS
- File upload validation and security
- Input sanitization and filtering

## 8. Technical Features

### 8.1 User Interface

- Responsive Bootstrap 5 interface
- Form validation and user feedback
- Search and filter functionality
- Pagination for large datasets
- Export capabilities (CSV/Excel)

### 8.2 Data Management

- Primary key constraints and foreign key relationships
- Database triggers for business rules
- Stored procedures for complex operations
- Views for reporting and analytics
- Data integrity enforcement

### 8.3 Performance

- Efficient database queries with proper indexing
- Pagination to handle large datasets
- Optimized SQL queries
- Proper indexing on frequently queried fields
- Caching where appropriate

## 9. Integration Points

### 9.1 Document Management

- External file storage for large documents
- Link to cloud storage services (Google Drive, etc.)
- Document versioning and tracking
- Secure access to sensitive documents

### 9.2 Notification System

- In-app notifications
- Email notifications (stub implementation)
- Digest notifications
- User preference management

### 9.3 SSO (Planned)

- Single Sign-On stub implementation
- OIDC/SAML integration planning
- Institutional authentication support

## 10. Reporting and Analytics

### 10.1 Dashboard Views

- Executive dashboard with key metrics
- Financial dashboard with budget utilization
- Progress tracking dashboard
- Department-level aggregation

### 10.2 Standard Reports

- Proposal status reports
- Financial utilization reports
- Outcome achievement reports
- Review and evaluation summary
- Department and program analysis

### 10.3 Custom Reports

- Filterable data views
- Export to CSV/Excel
- Custom date range selection
- Multi-parameter filtering

## 11. Proposal Guidelines (Output Planning)

The Proposal Guidelines module in SIM-PPM provides clear instructions for lecturers or applicants to create and submit research and community service proposals through the native PHP web system. This process follows a structured multi-step workflow to ensure data consistency and compliance with the funding scheme requirements.

**Implementation Status**: ✅ Fully implemented with dedicated UI for planning outputs during proposal creation and management. Output planning functionality is available via the "Output Rencana" button in the proposal detail view, accessible through the `proposal_output_planned` page.

### 11.1 Proposal Submission Stages

### 11.1 Proposal Submission Stages

1. **Proposal Identification**
   The applicant fills in basic proposal information such as title, focus area, activity type (Research/Community Service), funding scheme, and a short summary.

2. **Team Members**
   The applicant adds team members (lecturers, students, or partners) as required by the selected scheme. The system verifies membership based on NIDN/NIM identifiers.

3. **Activity Partners**
   For schemes requiring collaboration, the applicant selects or adds partner institution data. Validation ensures the partner is not duplicated and is relevant to the project’s field.

4. **Budget Planning (RAB)**
   The applicant prepares the detailed budget using cost components defined in the selected scheme. The system validates limits, required categories, and total amount according to the scheme rules.

5. **Supporting Documents Upload**
   The applicant uploads necessary documents such as statements, CVs, and attachments. Each document is verified for format and completeness.

6. **Outcome Check (Final Step)**
   The applicant must fill in the expected outcomes according to the selected scheme, including both mandatory and additional outputs. This data is used for monitoring and final evaluation.

7. **Proposal Submission**
   Once all steps are complete and system validations pass, the proposal can be submitted for administrative verification.

### 11.2 Automatic Validation

- Validation of data and document completeness
- Validation of RAB compliance with funding scheme rules
- Validation that all mandatory outputs are filled before submission
- The system displays error or warning notifications before final submission

### 11.3 Notifications and Revisions

- After submission, proposals can be returned for revision by the Verificator if inconsistencies are found.
- The system sends automatic notifications (in-app/email stub) to inform the applicant.

---

## 12. Outputs (Mandatory & Additional) - Implementation Status: ✅

The **Proposal Outputs** module records and monitors the achievement of research and community service results based on the funding scheme requirements. This data is used for performance evaluation, final reporting, and publication tracking.

**Implementation Status**: ✅ Fully implemented with both planned outputs (`luaran_proposal` table) and actual outputs (`luaran` table) management. The system supports tracking from planning through to verification with proper role-based permissions.

### 12.1 Output Structure

| Output Type                 | Journal/Publication Name    | Journal Grade | Description                                        |
| --------------------------- | --------------------------- | ------------- | -------------------------------------------------- |
| Scientific Article          | National Accredited Journal | Sinta 2       | Mandatory output for Basic Research scheme         |
| Conference Proceedings      | National Seminar            | -             | Optional additional output                         |
| Textbook                    | ISBN Registered             | -             | Additional output for Community Service activities |
| Intellectual Property (HKI) | Patent/Certificate          | -             | Mandatory output for Innovation Scheme             |

### 12.2 Mandatory Outputs

Mandatory outputs are defined by the **Funding Scheme** configuration. Each scheme specifies the minimum outputs that must be achieved for the proposal to be considered _completed_.

| Funding Scheme     | Mandatory Output Type               | Minimum Grade |
| ------------------ | ----------------------------------- | ------------- |
| Basic Research     | National Accredited Journal Article | Sinta 3       |
| Applied Research   | International Journal Article       | Scopus Q4     |
| Community Service  | Textbook or Module                  | -             |
| Product Innovation | Registered HKI                      | -             |

The system automatically displays the list of mandatory outputs required during the _Outcome Check_ step based on the applicant’s selected scheme.

### 12.3 Additional Outputs

Additional outputs are those proposed by the **Applicant** voluntarily, beyond the mandatory ones. They serve as value-added contributions and can increase the proposal’s evaluation score.

Examples of additional outputs:

- Extra articles in other journals
- Public dissemination videos
- Prototype products
- Application or system development

The system allows applicants to add additional outputs during the project period as long as they align with the proposal type and objectives.

### 12.4 Output Validation and Evaluation

- Each output is verified by the _Scheme Manager_ based on uploaded evidence (PDF file, publication link, or patent certificate)
- Validation is required before the final report is approved
- Completion of mandatory outputs determines the project’s final status

### 12.5 Database Relationships and User Interface

Tables used:

- **luaran_proposal**: stores planned outputs for each proposal
- **luaran**: stores actual verified outputs
- **skema_hibah**: defines the mandatory outputs for each scheme

Table relationships:

```
proposal.id → luaran_proposal.proposal_id
luaran_proposal.id → luaran.luaran_proposal_id
skema_hibah.id → luaran_proposal.skema_id
```

**User Interface**: 
- Planned outputs management: Accessible via the `proposal_output_planned` page (added to proposal detail view)
- Actual outputs management: Available through `luaran_index`, `luaran_add`, and `luaran_verify` pages
- Output verification: Available for admin/manager/verifikator roles through the `luaran_verify` page

Through this integration, the system can automatically track the realization of outputs from planning to final publication in a measurable and transparent manner.

## Conclusion

SIM-PPM is a comprehensive system designed to manage the complete lifecycle of research and community service projects. The system implements modern security practices, role-based access control, and efficient workflows to streamline the PPM process from proposal submission to final reporting. The modular architecture allows for future enhancements and integration with institutional systems while maintaining data integrity and security.
