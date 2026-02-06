-- ====================================
-- DevLift Database Initialization
-- Run FIRST (00-init.sql)
-- ====================================

-- Create devlift_user
CREATE USER devlift_user WITH PASSWORD 'devlift_secure_password';

-- Grant privileges on devlift database
GRANT ALL PRIVILEGES ON DATABASE devlift TO devlift_user;

-- Grant schema privileges
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO devlift_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO devlift_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON FUNCTIONS TO devlift_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TYPES TO devlift_user;

GRANT USAGE ON SCHEMA public TO devlift_user;
GRANT CREATE ON SCHEMA public TO devlift_user;

SELECT 'User devlift_user created!' AS status;

