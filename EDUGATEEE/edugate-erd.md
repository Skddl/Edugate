erDiagram
    USERS ||--o{ USER_ROLES : has
    USER_ROLES {
      int id PK
      varchar role_name
    }

    USERS {
      int id PK
      varchar username
      varchar password_hash
      varchar first_name
      varchar last_name
      varchar email
      tinyint is_active
      datetime created_at
    }

    PRE_REGISTRATIONS }o--|| STUDENTS : creates
    STUDENTS ||--o{ GUARDIANS : has
    STUDENTS ||--o{ ENROLLMENTS : has
    ENROLLMENTS }o--|| GRADE_LEVELS : for
    PAYMENT_RECORDS }o--|| ENROLLMENTS : pays_for
    REQUIRED_DOCUMENTS }o--o{ PRE_REG_DOCS : list
    PRE_REGISTRATIONS ||--o{ PRE_REG_DOCS : attached

    PRE_REGISTRATIONS {
      int id PK
      enum student_type ('pre-elem','elem')
      varchar last_name
      varchar first_name
      varchar middle_name
      date birth_date
      enum gender ('M','F','O')
      varchar contact_number
      varchar email
      varchar address
      varchar previous_school
      date submitted_at
      enum status ('pending','approved','rejected')
      varchar remarks
    }

    STUDENTS {
      int id PK
      varchar student_number UNIQUE
      varchar last_name
      varchar first_name
      varchar middle_name
      date birth_date
      enum gender ('M','F','O')
      date enrolled_at
      int grade_level_id FK
      varchar status
    }

    GUARDIANS {
      int id PK
      int student_id FK
      varchar name
      varchar relationship
      varchar contact_number
      varchar address
    }

    GRADE_LEVELS {
      int id PK
      varchar code
      varchar name
      text description
    }

    ENROLLMENTS {
      int id PK
      int student_id FK
      int grade_level_id FK
      year school_year
      date date_enrolled
      enum status ('active','completed','withdrawn')
    }

    PAYMENT_RECORDS {
      int id PK
      int enrollment_id FK
      decimal amount
      date payment_date
      varchar payment_method
      varchar reference_number
    }

    REQUIRED_DOCUMENTS {
      int id PK
      varchar code
      varchar name
      text notes
    }

    PRE_REG_DOCS {
      int id PK
      int pre_reg_id FK
      int document_id FK
      varchar file_path
      date uploaded_at
    }

    AUDIT_LOGS {
      int id PK
      int user_id FK
      varchar action
      text details
      datetime created_at
    }
