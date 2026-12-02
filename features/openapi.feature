Feature: Describe the JSON API of an application with an OpenAPI document built from its routes
  As a developer, I need an OpenAPI document of the JSON API, deduced from the routes and their defaults, as the
  endpoints of East Common use them, and completed by the route option `openapi`. Only routes with a default `api`
  and a path matching the patterns `openApiPaths` are in the document.

  Background:
    Given I have DI With Symfony initialized for API

  Scenario: Get the OpenAPI document, with operations deduced from the defaults of the routes and their forms
    When the API client sends a "GET" request to "https://foo.com/documentation/api/openapi.json"
    Then the API response status code is 200
    And the API response is a JSON response
    And the API response contains:
      """
      {
        "openapi": "3.1.0",
        "info": {
          "title": "East Common tests",
          "version": "1.0.0",
          "description": "API of the tests"
        },
        "paths": {
          "/api/v1/my_object/new": {
            "post": {
              "operationId": "_teknoo_common_tests_api_my_object_new_post",
              "requestBody": {
                "required": true,
                "content": {
                  "application/json": {
                    "schema": {
                      "type": "object",
                      "properties": {
                        "name": {
                          "type": "string"
                        },
                        "slug": {
                          "type": "string"
                        },
                        "saved": {
                          "type": "string"
                        }
                      }
                    }
                  }
                }
              },
              "responses": {
                "302": {
                  "description": "Redirection to the resource",
                  "headers": {
                    "Location": {
                      "schema": {
                        "type": "string"
                      }
                    }
                  }
                },
                "400": {
                  "description": "Invalid form or request",
                  "content": {
                    "application/json": {
                      "schema": {
                        "oneOf": [
                          {
                            "$ref": "#/components/schemas/FormErrorsEnvelope"
                          },
                          {
                            "$ref": "#/components/schemas/ErrorEnvelope"
                          }
                        ]
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              }
            },
            "put": {
              "operationId": "_teknoo_common_tests_api_my_object_new_put",
              "requestBody": {
                "required": true,
                "content": {
                  "application/json": {
                    "schema": {
                      "type": "object",
                      "properties": {
                        "name": {
                          "type": "string"
                        },
                        "slug": {
                          "type": "string"
                        },
                        "saved": {
                          "type": "string"
                        }
                      }
                    }
                  }
                }
              },
              "responses": {
                "302": {
                  "description": "Redirection to the resource",
                  "headers": {
                    "Location": {
                      "schema": {
                        "type": "string"
                      }
                    }
                  }
                },
                "400": {
                  "description": "Invalid form or request",
                  "content": {
                    "application/json": {
                      "schema": {
                        "oneOf": [
                          {
                            "$ref": "#/components/schemas/FormErrorsEnvelope"
                          },
                          {
                            "$ref": "#/components/schemas/ErrorEnvelope"
                          }
                        ]
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              }
            }
          },
          "/api/v1/my_objects": {
            "get": {
              "operationId": "_teknoo_common_tests_api_my_object_list",
              "parameters": [
                {
                  "name": "page",
                  "in": "query",
                  "required": false,
                  "schema": {
                    "type": "integer",
                    "minimum": 1
                  }
                },
                {
                  "name": "order",
                  "in": "query",
                  "required": false,
                  "schema": {
                    "type": "string"
                  }
                },
                {
                  "name": "direction",
                  "in": "query",
                  "required": false,
                  "schema": {
                    "type": "string",
                    "enum": [
                      "ASC",
                      "DESC"
                    ]
                  }
                }
              ],
              "responses": {
                "200": {
                  "description": "Success",
                  "content": {
                    "application/json": {
                      "schema": {
                        "$ref": "#/components/schemas/CollectionEnvelope"
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              }
            }
          },
          "/api/v1/my_object/{id}/delete": {
            "post": {
              "operationId": "_teknoo_common_tests_api_my_object_delete_post",
              "parameters": [
                {
                  "name": "id",
                  "in": "path",
                  "required": true,
                  "schema": {
                    "type": "string"
                  }
                }
              ],
              "responses": {
                "200": {
                  "description": "Success",
                  "content": {
                    "application/json": {
                      "schema": {
                        "$ref": "#/components/schemas/ObjectEnvelope"
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              }
            },
            "delete": {
              "operationId": "_teknoo_common_tests_api_my_object_delete_delete",
              "parameters": [
                {
                  "name": "id",
                  "in": "path",
                  "required": true,
                  "schema": {
                    "type": "string"
                  }
                }
              ],
              "responses": {
                "200": {
                  "description": "Success",
                  "content": {
                    "application/json": {
                      "schema": {
                        "$ref": "#/components/schemas/ObjectEnvelope"
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              }
            }
          },
          "/api/v1/my_object/{id}": {
            "get": {
              "operationId": "_teknoo_common_tests_api_my_object_edit_get",
              "parameters": [
                {
                  "name": "id",
                  "in": "path",
                  "required": true,
                  "schema": {
                    "type": "string"
                  }
                }
              ],
              "responses": {
                "200": {
                  "description": "Success",
                  "content": {
                    "application/json": {
                      "schema": {
                        "$ref": "#/components/schemas/ObjectEnvelope"
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              }
            },
            "put": {
              "operationId": "_teknoo_common_tests_api_my_object_edit_put",
              "parameters": [
                {
                  "name": "id",
                  "in": "path",
                  "required": true,
                  "schema": {
                    "type": "string"
                  }
                }
              ],
              "requestBody": {
                "required": true,
                "content": {
                  "application/json": {
                    "schema": {
                      "type": "object",
                      "properties": {
                        "name": {
                          "type": "string"
                        },
                        "slug": {
                          "type": "string"
                        },
                        "saved": {
                          "type": "string"
                        }
                      }
                    }
                  }
                }
              },
              "responses": {
                "200": {
                  "description": "Success",
                  "content": {
                    "application/json": {
                      "schema": {
                        "$ref": "#/components/schemas/ObjectEnvelope"
                      }
                    }
                  }
                },
                "400": {
                  "description": "Invalid form or request",
                  "content": {
                    "application/json": {
                      "schema": {
                        "oneOf": [
                          {
                            "$ref": "#/components/schemas/FormErrorsEnvelope"
                          },
                          {
                            "$ref": "#/components/schemas/ErrorEnvelope"
                          }
                        ]
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              }
            }
          },
          "/api/v1/user/{id}": {
            "put": {
              "operationId": "_teknoo_common_tests_api_user_edit_put",
              "parameters": [
                {
                  "name": "id",
                  "in": "path",
                  "required": true,
                  "schema": {
                    "type": "string"
                  }
                }
              ],
              "requestBody": {
                "required": true,
                "content": {
                  "application/json": {
                    "schema": {
                      "type": "object",
                      "properties": {
                        "firstName": {
                          "type": "string"
                        },
                        "lastName": {
                          "type": "string"
                        },
                        "roles": {
                          "type": "array",
                          "items": {
                            "type": "string",
                            "enum": [
                              "ROLE_USER",
                              "ROLE_ADMIN"
                            ]
                          }
                        },
                        "email": {
                          "type": "string",
                          "format": "email"
                        },
                        "active": {
                          "type": "boolean"
                        }
                      }
                    }
                  }
                }
              },
              "responses": {
                "200": {
                  "description": "Success",
                  "content": {
                    "application/json": {
                      "schema": {
                        "$ref": "#/components/schemas/ObjectEnvelope"
                      }
                    }
                  }
                },
                "400": {
                  "description": "Invalid form or request",
                  "content": {
                    "application/json": {
                      "schema": {
                        "oneOf": [
                          {
                            "$ref": "#/components/schemas/FormErrorsEnvelope"
                          },
                          {
                            "$ref": "#/components/schemas/ErrorEnvelope"
                          }
                        ]
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              }
            }
          }
        },
        "security": [
          {
            "bearerAuth": []
          }
        ],
        "components": {
          "schemas": {
            "Meta": {
              "type": "object",
              "properties": {
                "id": {
                  "type": "string"
                },
                "@class": {
                  "type": "string"
                }
              }
            },
            "ObjectEnvelope": {
              "type": "object",
              "required": [
                "meta",
                "data"
              ],
              "properties": {
                "meta": {
                  "$ref": "#/components/schemas/Meta"
                },
                "data": []
              }
            },
            "CollectionEnvelope": {
              "type": "object",
              "required": [
                "meta",
                "data"
              ],
              "properties": {
                "meta": {
                  "type": "object",
                  "required": [
                    "totalPages",
                    "page",
                    "count"
                  ],
                  "properties": {
                    "totalPages": {
                      "type": "integer"
                    },
                    "page": {
                      "type": "integer"
                    },
                    "count": {
                      "type": "integer"
                    }
                  }
                },
                "data": {
                  "type": "array",
                  "items": []
                }
              }
            },
            "FormErrorsEnvelope": {
              "type": "object",
              "required": [
                "meta",
                "data"
              ],
              "properties": {
                "meta": {
                  "type": "object",
                  "required": [
                    "errors"
                  ],
                  "properties": {
                    "errors": {
                      "const": true
                    }
                  }
                },
                "data": {
                  "type": "object",
                  "description": "Messages of the invalid fields, by path of field (`.name`)",
                  "additionalProperties": {
                    "type": "string"
                  }
                }
              }
            },
            "ErrorEnvelope": {
              "type": "object",
              "required": [
                "meta",
                "data"
              ],
              "properties": {
                "meta": {
                  "type": "object",
                  "required": [
                    "error"
                  ],
                  "properties": {
                    "error": {
                      "const": true
                    }
                  }
                },
                "data": {
                  "type": "object",
                  "required": [
                    "code",
                    "message"
                  ],
                  "properties": {
                    "code": {
                      "type": "integer"
                    },
                    "message": {
                      "type": "string"
                    },
                    "previous": {
                      "type": "array",
                      "items": {
                        "type": "object",
                        "required": [
                          "code",
                          "message"
                        ],
                        "properties": {
                          "code": {
                            "type": "integer"
                          },
                          "message": {
                            "type": "string"
                          }
                        }
                      }
                    }
                  }
                }
              }
            }
          },
          "responses": {
            "Error": {
              "description": "Error",
              "content": {
                "application/json": {
                  "schema": {
                    "$ref": "#/components/schemas/ErrorEnvelope"
                  }
                }
              }
            }
          },
          "securitySchemes": {
            "bearerAuth": {
              "type": "http",
              "scheme": "bearer",
              "bearerFormat": "JWT"
            }
          }
        }
      }
      """

  Scenario: Get the OpenAPI document, with the data, the tag and the summary read in the templates and loaders of routes
    When the API client sends a "GET" request to "https://foo.com/documentation/api/openapi.json"
    Then the API response status code is 200
    And the API response contains:
      """
      {
        "paths": {
          "/api/v1/my_objects": {
            "get": {
              "tags": ["My Object"],
              "summary": "List My Object",
              "responses": {
                "200": {
                  "content": {
                    "application/json": {
                      "schema": {
                        "$ref": "#/components/schemas/CollectionEnvelope",
                        "properties": {
                          "meta": {
                            "type": "object",
                            "required": ["totalPages", "page", "count"],
                            "properties": {
                              "totalPages": {"type": "integer"},
                              "page": {"type": "integer"},
                              "count": {"type": "integer"}
                            }
                          },
                          "data": {"type": "array", "items": {"$ref": "#/components/schemas/MyObject.api"}}
                        }
                      }
                    }
                  }
                }
              }
            }
          },
          "/api/v1/user/{id}/delete": {
            "delete": {
              "tags": ["User"],
              "summary": "Delete User",
              "responses": {
                "200": {
                  "content": {
                    "application/json": {
                      "schema": {
                        "$ref": "#/components/schemas/ObjectEnvelope",
                        "properties": {
                          "meta": {"$ref": "#/components/schemas/Meta"},
                          "data": {"$ref": "#/components/schemas/User.digest"}
                        }
                      }
                    }
                  }
                }
              }
            }
          }
        },
        "components": {
          "schemas": {
            "MyObject.api": {
              "type": "object",
              "properties": {
                "@class": {"type": "string", "const": "Teknoo\\Tests\\East\\Common\\Behat\\Object\\MyObject"},
                "id": {"type": ["string", "null"]},
                "name": {"type": ["string", "null"]},
                "slug": {"type": ["string", "null"]}
              },
              "required": ["@class", "id", "name", "slug"]
            },
            "User.digest": {
              "type": "object",
              "properties": {
                "@class": {"type": "string", "const": "Teknoo\\East\\Common\\Object\\User"},
                "id": {"type": ["string", "null"]},
                "email": {"type": "string"}
              },
              "required": ["@class", "id", "email"]
            }
          }
        }
      }
      """

  Scenario: Routes outside the API and the route of the document are not in the OpenAPI document
    When the API client sends a "GET" request to "https://foo.com/documentation/api/openapi.json"
    Then the API response status code is 200
    And the API response does not contain the key "/user/login" in "paths"
    And the API response does not contain the key "/documentation/api/openapi.json" in "paths"
    And the API response does not contain the key "/secured-api/v1/me" in "paths"

  Scenario: The route option `openapi` completes the deduced operations
    When the API client sends a "GET" request to "https://foo.com/documentation/api/openapi.json"
    Then the API response status code is 200
    And the API response contains:
      """
      {
        "paths": {
          "/secured-api/v1/login": {
            "post": {
              "operationId": "_teknoo_common_api_jwt_login",
              "responses": {
                "200": {
                  "description": "The JWT token",
                  "content": {
                    "application/json": {
                      "schema": {
                        "type": "object",
                        "required": [
                          "meta",
                          "data"
                        ],
                        "properties": {
                          "meta": {
                            "type": "object",
                            "properties": {
                              "error": {
                                "const": false
                              }
                            }
                          },
                          "data": {
                            "type": "object",
                            "required": [
                              "token"
                            ],
                            "properties": {
                              "token": {
                                "type": "string"
                              }
                            }
                          }
                        }
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              },
              "summary": "Log in with an API key and get a JWT token",
              "security": [],
              "requestBody": {
                "required": true,
                "content": {
                  "application/json": {
                    "schema": {
                      "type": "object",
                      "required": [
                        "username",
                        "token"
                      ],
                      "properties": {
                        "username": {
                          "type": "string",
                          "description": "The name of the API key and the email of the user: `<key name>:<email>`"
                        },
                        "token": {
                          "type": "string",
                          "description": "The secret of the API key"
                        }
                      }
                    }
                  }
                }
              }
            }
          },
          "/secured-api/v1/jwt/create-token": {
            "post": {
              "operationId": "_teknoo_common_api_jwt_create",
              "requestBody": {
                "required": true,
                "content": {
                  "application/json": {
                    "schema": {
                      "type": "object",
                      "properties": {
                        "expirationDate": {
                          "type": "string",
                          "format": "date"
                        }
                      }
                    }
                  }
                }
              },
              "responses": {
                "200": {
                  "description": "The JWT token",
                  "content": {
                    "application/json": {
                      "schema": {
                        "type": "object",
                        "required": [
                          "meta",
                          "data"
                        ],
                        "properties": {
                          "meta": {
                            "type": "object",
                            "properties": {
                              "error": {
                                "const": false
                              }
                            }
                          },
                          "data": {
                            "type": "object",
                            "required": [
                              "token"
                            ],
                            "properties": {
                              "token": {
                                "type": "string"
                              }
                            }
                          }
                        }
                      }
                    }
                  }
                },
                "400": {
                  "description": "Invalid form or request",
                  "content": {
                    "application/json": {
                      "schema": {
                        "oneOf": [
                          {
                            "$ref": "#/components/schemas/FormErrorsEnvelope"
                          },
                          {
                            "$ref": "#/components/schemas/ErrorEnvelope"
                          }
                        ]
                      }
                    }
                  }
                },
                "4XX": {
                  "$ref": "#/components/responses/Error"
                },
                "5XX": {
                  "$ref": "#/components/responses/Error"
                }
              },
              "summary": "Get a new JWT token from a valid one"
            }
          }
        }
      }
      """

  Scenario: Get the page of Swagger UI, reading the OpenAPI document
    When the API client sends a "GET" request to "https://foo.com/documentation/api"
    Then the API response status code is 200
    And the response body contains:
      """
      <link rel="stylesheet" href="/libs/swagger-ui/swagger-ui.css">
      <div id="swagger-ui"></div>
      <script src="/libs/swagger-ui/swagger-ui-bundle.js"></script>
      <script>
          window.ui = SwaggerUIBundle({
              url: '\/documentation\/api\/openapi.json',
      """

  Scenario: Get the page of Swagger UI, with the links to the operations in the URL by default
    When the API client sends a "GET" request to "https://foo.com/documentation/api"
    Then the API response status code is 200
    And the response body contains:
      """
              dom_id: '#swagger-ui',
              deepLinking: true,
      """

  Scenario: Get the page of Swagger UI in a layout with a base element, without the links to the operations in the URL
    When the API client sends a "GET" request to "https://foo.com/documentation/api-without-deep-linking"
    Then the API response status code is 200
    And the response body contains:
      """
              dom_id: '#swagger-ui',
              deepLinking: false,
      """

  Scenario: Get the page of Swagger UI, with a nonce on its scripts
    When the API client sends a "GET" request to "https://foo.com/documentation/api-with-nonce"
    Then the API response status code is 200
    And the response body contains:
      """
      <script src="/libs/swagger-ui/swagger-ui-bundle.js" nonce="abc123"></script>
      <script nonce="abc123">
      """


  Scenario: The query of the request cannot change the OpenAPI document
    When the API client sends a "GET" request to "https://foo.com/documentation/api/openapi.json?objectViewKey=openApiDocument&objectInstance[x]=1&viewParameters[openApiDocument][x]=1"
    Then the API response status code is 200
    And the API response contains:
      """
      {"openapi": "3.1.0", "info": {"title": "East Common tests"}}
      """

  Scenario: The query of the request cannot change the scripts of the page of Swagger UI
    When the API client sends a "GET" request to "https://foo.com/documentation/api?objectViewKey=swaggerUiJs&objectInstance=https://example.org/x.js&viewParameters[swaggerUiJs]=https://example.org/x.js&swaggerUiJs=https://example.org/x.js"
    Then the API response status code is 200
    And the response body contains:
      """
      <script src="/libs/swagger-ui/swagger-ui-bundle.js"></script>
      """
