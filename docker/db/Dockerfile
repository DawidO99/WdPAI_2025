FROM postgres:15

# Use default postgres user for init
ENV POSTGRES_PASSWORD=docker
ENV POSTGRES_DB=devlift
ENV POSTGRES_USER=postgres

# Copy schema
COPY . /app/database

# Create init script in proper location
RUN mkdir -p /docker-entrypoint-initdb.d
COPY docker/db/init.sql /docker-entrypoint-initdb.d/01-init.sql
COPY src/Database/schema.sql /docker-entrypoint-initdb.d/02-schema.sql