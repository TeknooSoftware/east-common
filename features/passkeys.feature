Feature: Manage the passkeys of a user from web pages
  As a developer, I need to let a signed in user register, list and remove its passkeys from web pages, with the
  endpoints, the form and the routes shipped by East Common (`passkeys_routing.yaml`). HTML templates are provided by
  applications : here, the test application renders the page as JSON, with the passkeys of the user and the options
  for the browser. A software authenticator answers in place of the browser.

  Background:
    Given I have DI With Symfony initialized for API
    And a user with password "testtest"
    And set current datetime to "2050-06-01 12:00:00"
    And Symfony will receive the POST request "https://foo.com/user/check" with "_username=admin@teknoo.software&_password=testtest"
    And The client must accept a response
    And a session must be opened

  Scenario: Display the page of passkeys of a user without passkey
    When Symfony will receive the GET request "https://foo.com/user/common/passkeys"
    Then The client must accept a response
    And the API response contains:
      """
      {
        "meta": {
          "error": false
        },
        "data": {
          "passkeys": []
        }
      }
      """
    And the value "data.creationOptions" of the API response matches "/userVerification.{3}required.{3}residentKey.{3}required/"

  Scenario: Register a passkey from the web form
    When Symfony will receive the GET request "https://foo.com/user/common/passkeys"
    And The client must accept a response
    And the browser registers the passkey "My phone" from the page
    Then The client must accept a response
    And An object "userid" must be updated
    And the user has the passkey "My phone" of the authenticator
    And the API response contains:
      """
      {
        "meta": {
          "error": false
        },
        "data": {
          "passkeys": [
            {
              "name": "My phone",
              "createdAt": "2050-06-01 12:00:00",
              "backedUp": true
            }
          ]
        }
      }
      """

  Scenario: Register a passkey without the answer of the authenticator
    When Symfony will receive the GET request "https://foo.com/user/common/passkeys"
    And The client must accept a response
    And the browser registers the passkey "My phone" without the answer of the authenticator
    Then The client must accept a response
    And the user has no passkey
    And the API response contains:
      """
      {
        "meta": {
          "error": true
        },
        "data": {
          "passkeys": []
        }
      }
      """

  Scenario: Register a passkey refused when the authenticator does not verify the user
    Given the authenticator does not verify the user
    When Symfony will receive the GET request "https://foo.com/user/common/passkeys"
    And The client must accept a response
    And the browser registers the passkey "My phone" from the page
    Then the user has no passkey
    And the API response contains:
      """
      {
        "meta": {
          "error": true
        },
        "data": {
          "code": 403,
          "message": "teknoo.east.common.passkeys.error.invalid"
        }
      }
      """

  Scenario: Remove a passkey of a user with a CSRF token
    Given a passkey of the user
    When the user deletes its passkey with the CSRF token "teknoo_east_common_passkeys_delete"
    Then The client must accept a response
    And An object "userid" must be updated
    And the user has no passkey
    And It is redirect to "/user/common/passkeys"

  Scenario: Remove a passkey of a user refused without CSRF token
    Given a passkey of the user
    When the user deletes its passkey without CSRF token
    Then the user has the passkey "My phone" of the authenticator
