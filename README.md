## php

- 1.  Open your request in Postman.
- 2.  Go to the Headers tab.
- 3.  Add a new header:
- Key: Authorization
- Value: Bearer demo-key-123 (or simply demo-key-123)

1. Create a User [POST]

   - URL: http://localhost:8080/api/users
   - Method: POST
   - Body: Select raw and JSON from the dropdown, then enter:

     {
     "name": "Alice Wonderland",
     "email": "alice@example.com",
     "password": "securepassword123"
     }

2. Update a User [PUT]

- URL: http://localhost:8080/api/users/1 (Replace 1 with the ID of the user you want to update)
- Method: PUT
- Body: Select raw and JSON, then enter the fields you want to change:

  {
  "name": "John Updated",
  "email": "john.new@example.com"
  }

3. Delete a User [DELETE]

- URL: http://localhost:8080/api/users/2 (Replace 2 with the ID of the user you want to delete)
- Method: DELETE
- Body: None required.

## pyhon

Root & Health Endpoints

- `GET /`

  - Description: Check if API is running.
  - Headers: None required.
  - Query Params: None.
  - Body: None.

- `GET /health`

  - Description: Simple health check.
  - Headers: None required.
  - Query Params: None.
  - Body: None.

- `GET /api/health`
  - Description: API-specific health check.
  - Headers: None required.
  - Query Params: None.
  - Body: None.

---

User Endpoints

- `GET /api/users`

  - Description: Retrieve a list of users with pagination.
  - Headers: None required.
  - Query Params:
    - limit (integer, required): Number of items to return.
    - offset (integer, required): Number of items to skip.
  - Body: None.

- `POST /api/users`
  - Description: Create a new user.
  - Headers: Content-Type: application/json
  - Query Params: None.
  - Body (JSON):

{
"email": "user@example.com", // required, valid email
"name": "string", // required
"password": "string" // required
}

- `GET /api/`

  - Description: Get a single user by ID.
  - Headers: None required.
  - Query Params:
    - id (integer, required): The ID of the user to retrieve.
  - Body: None.

- `PUT /api/`
  - Description: Update a user's information.
  - Headers: Content-Type: application/json
  - Query Params:
    - id (integer, required): The ID of the user to update.
  - Body (JSON): (All fields are optional)

1 {
2 "email": "user@example.com",
3 "name": "string",
4 "password": "string"
5 }

- `DELETE /api/`
  - Description: Delete a user.
  - Headers: None required.
  - Query Params:
    - id (integer, required): The ID of the user to delete.
  - Body: None.
