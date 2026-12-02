Feature: Sign in a user on a website with a passkey, without its email and its password

  Scenario: The browser gets the options of a sign in with a passkey
    Given I have DI With Symfony initialized
    And a twig templating engine
    When the browser asks the options of a sign in with a passkey
    Then The client must accept a response
    And the browser gets the options of a sign in with a passkey

  Scenario: Sign in with a passkey
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey of the user
    And the counter of the authenticator is 5
    When the browser asks the options of a sign in with a passkey
    Then The client must accept a response
    When the browser signs in with the passkey
    Then The client must accept a response
    And a passkey session must be opened
    And the counter of the passkey of the user is 5
    And It is redirect to "/user/home"

  Scenario: Sign in with a passkey, the user must give the code of its 2FA
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And an 2FA authentication with a TOTP provider enabled
    And a passkey of the user
    When the browser asks the options of a sign in with a passkey
    Then The client must accept a response
    When the browser signs in with the passkey
    Then The client must accept a response
    And It is redirect to "/user/home"
    When the client follows the redirection
    Then The client must accept a response
    And It is redirect to "/user/2fa"
    When Symfony will receive a valid 2FA Code
    Then The client must accept a response
    And a passkey session must be opened
    And It is redirect to "/user"

  Scenario: Sign in with a passkey refused without the answer of the browser
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey of the user
    When the browser signs in without the answer of the passkey
    Then The client must accept a response
    And no session must be opened
    And It is redirect to "/user/login"

  Scenario: Sign in with a passkey refused without the options of the website
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey of the user
    When the browser asks the options of a sign in with a passkey
    And the browser signs in with the passkey
    Then The client must accept a response
    And no session must be opened
    And It is redirect to "/user/login"

  Scenario: Sign in with a passkey refused when the browser sends again the same answer
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey of the user
    When the browser asks the options of a sign in with a passkey
    Then The client must accept a response
    When the browser signs in with the passkey
    Then The client must accept a response
    And a passkey session must be opened
    When the browser sends again the same answer of the passkey
    Then The client must accept a response
    And It is redirect to "/user/login"

  Scenario: Sign in with a passkey unknown by the website refused
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey unknown by the website
    When the browser asks the options of a sign in with a passkey
    Then The client must accept a response
    When the browser signs in with the passkey
    Then The client must accept a response
    And no session must be opened
    And It is redirect to "/user/login"

  Scenario: Sign in with a removed passkey refused
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey of the user
    And the passkey of the user is removed
    When the browser asks the options of a sign in with a passkey
    Then The client must accept a response
    When the browser signs in with the passkey
    Then The client must accept a response
    And no session must be opened
    And It is redirect to "/user/login"

  Scenario: Sign in with a passkey refused when the authenticator does not verify the user
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey of the user
    And the authenticator does not verify the user
    When the browser asks the options of a sign in with a passkey
    Then The client must accept a response
    When the browser signs in with the passkey
    Then The client must accept a response
    And no session must be opened
    And It is redirect to "/user/login"

  Scenario: Sign in with a passkey refused with a wrong signature
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey of the user
    And the authenticator gives a wrong signature
    When the browser asks the options of a sign in with a passkey
    Then The client must accept a response
    When the browser signs in with the passkey
    Then The client must accept a response
    And no session must be opened
    And It is redirect to "/user/login"

  Scenario: Sign in with a passkey refused from another website
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey of the user
    And the browser is on the website "https://evil.foo.com"
    When the browser asks the options of a sign in with a passkey
    Then The client must accept a response
    When the browser signs in with the passkey
    Then The client must accept a response
    And no session must be opened
    And It is redirect to "/user/login"

  Scenario: Sign in with a password is still available for a user with a passkey
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a user with password "testtest"
    And a passkey of the user
    When Symfony will receive the POST request "https://foo.com/user/check" with "_username=admin@teknoo.software&_password=testtest"
    Then The client must accept a response
    And a session must be opened
    And It is redirect to "/user"
