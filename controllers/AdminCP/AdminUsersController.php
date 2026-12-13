<?php

namespace App\Controller\AdminCP;

use App\Account;
use App\AwardHandler;
use App\Config\Config;
use App\Entity\User;
use App\Entity\UserAward;
use App\Entity\UserBio;
use App\Enum\UserRole;
use App\FlashMessage;
use App\Mailer;
use App\Notifications\Notification\AwardNotification;
use App\Notifications\NotificationCenter;
use Doctrine\ORM\EntityManager;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Csrf\Guard;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpNotFoundException;
use Twig\Environment as TwigEnvironment;

class AdminUsersController
{
    public function usersIndex(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
        EntityManager $em,
    ): Response {
        $users = $em->getRepository(User::class)->findAll();

        $response->getBody()->write(
            $twig->render('admincp/users/users.admincp.html.twig', [
                'users' => $users,
            ])
        );

        return $response;
    }

    public function userAddIndex(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
    ): Response {
        $response->getBody()->write(
            $twig->render('admincp/users/users.add.admincp.html.twig')
        );

        return $response;
    }

    public function userAdd(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
        EntityManager $em,
        FlashMessage $flash,
    ) {
        $success = true;

        $post     = $request->getParsedBody();
        $username = (string) ($post['username'] ?? '');
        $password = (string) ($post['password'] ?? '');

        $email = null;

        // Check username and password given
        if (!$username || !$password) {
            $flash->warning('You need to fill in a username and password.');
            $success = false;
        } else {

            // Username check
            $user = $em->getRepository(User::class)->findOneBy(['username' => $username]);
            if ($user) {
                $flash->warning('A user with this username already exists');
                $success = false;
            }

        }

        // Handle email address
        if (isset($post['email']) && \is_string($post['email']) && $post['email'] !== '') {

            // Check valid email address
            if (\filter_var($post['email'], \FILTER_VALIDATE_EMAIL) === false) {
                $flash->error('Invalid email address.');
                $success = false;
            } else {

                // Check if email address already exists
                $user_with_email = $em->getRepository(User::class)->findOneBy(['email' => $post['email']]);
                if ($user_with_email) {
                    $flash->warning('A user with this email address already exists');
                    $success = false;
                } else {
                    $email = $post['email'];
                }
            }
        }

        // Check valid role
        $role = UserRole::tryFrom((int) ($post['role'] ?? UserRole::User));
        if ($role === null) {
            $flash->error('Invalid user role.');
            $success = false;
        }

        // Return errors if one or more checks did not pass
        if (!$success) {
            $response->getBody()->write(
                $twig->render('admincp/users/users.add.admincp.html.twig')
            );

            return $response;
        }

        // Create user
        $user = new User();
        $user->setUsername($username);
        $user->setPassword($password);
        $user->setEmail($email);
        $user->setRole($role);
        $em->persist($user);
        $em->flush();

        $flash->success('User added!');

        $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

        return $response;
    }

    public function userViewIndex(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
        EntityManager $em,
        FlashMessage $flash,
        int $id,
    ) {

        $user = $em->getRepository(User::class)->find($id);

        if (!$user) {
            $flash->warning('User not found.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        $response->getBody()->write(
            $twig->render('admincp/users/user.admincp.html.twig', [
                'user'       => $user,
                'awards'     => AwardHandler::getAwardsFromCollection($user->getAwards()),
                'all_awards' => Config::get('awards.awards'),
                'bio'        => $em->getRepository(UserBio::class)->findOneBy(['user' => $user]),
            ])
        );

        return $response;
    }

    public function userEdit(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
        EntityManager $em,
        FlashMessage $flash,
        int $id,
    ) {
        $success = true;

        $email = null;

        // Get user
        /** @var User $user */
        $user = $em->getRepository(User::class)->find($id);
        if ($user == null) {
            $flash->warning('User not found.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        // Get post variables
        $post     = $request->getParsedBody();
        $username = (string) ($post['username'] ?? null);
        $password = (string) ($post['password'] ?? null);

        // Check if username is set
        if (!$username) {
            $flash->warning('You need to fill in the username');
            $success = false;
        } else {

            // Handle updated username
            if ($username !== $user->getUsername()) {

                // Username check
                $user_with_username = $em->getRepository(User::class)->findOneBy(['username' => $username]);
                if ($user_with_username && $user !== $user_with_username) {
                    $flash->warning("A user with the username \"{$username}\" already exists");
                    $success = false;
                }
            }
        }

        // Handle email address
        if (isset($post['email']) && \is_string($post['email']) && $post['email'] !== '') {
            $email = $post['email'];

            // Check valid email address
            if (\filter_var($email, \FILTER_VALIDATE_EMAIL) === false) {
                $flash->error('Invalid email address.');
                $success = false;
            } else {

                // Handle updated email address
                if ($email !== $user->getEmail()) {

                    // Check if email address already exists
                    $user_with_email = $em->getRepository(User::class)->findOneBy(['email' => $email]);
                    if ($user_with_email) {
                        $flash->warning("A user with the email address \"{$email}\" already exists");
                        $success = false;
                    }
                }
            }
        }

        // Check valid role
        $role = UserRole::tryFrom((int) ($post['role'] ?? 1));
        if ($role === null) {
            $flash->error('Invalid user role.');
            $success = false;
        }

        // Output errors if not successful
        if (!$success) {
            $response->getBody()->write(
                $twig->render('admincp/users/user.admincp.html.twig', [
                    'user'       => $user,
                    'awards'     => AwardHandler::getAwardsFromCollection($user->getAwards()),
                    'all_awards' => Config::get('awards.awards'),
                    'bio'        => $em->getRepository(UserBio::class)->findOneBy(['user' => $user]),
                ])
            );

            return $response;
        }

        // Update user
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setRole($role);

        // Update password if changed
        if ($password) {
            $user->setPassword($password);
        }

        $em->flush();

        $flash->success('User successfully updated!');

        // Return view
        $response->getBody()->write(
            $twig->render('admincp/users/user.admincp.html.twig', [
                'user'       => $user,
                'awards'     => AwardHandler::getAwardsFromCollection($user->getAwards()),
                'all_awards' => Config::get('awards.awards'),
                'bio'        => $em->getRepository(UserBio::class)->findOneBy(['user' => $user]),
            ])
        );

        return $response;
    }

    public function userBioEdit(
        Request $request,
        Response $response,
        TwigEnvironment $twig,
        EntityManager $em,
        FlashMessage $flash,
        int $id,
    ) {
        // Get user
        $user = $em->getRepository(User::class)->find($id);
        if (!$user) {
            $flash->warning('User not found.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        // Get post vars
        $post     = $request->getParsedBody();
        $about_me = (string) ($post['about_me'] ?? '');

        // Check if user has a bio
        $bio = $em->getRepository(UserBio::class)->findOneBy(['user' => $user]);
        if (empty($about_me)) {

            // Handle removal
            if ($bio) {
                $em->remove($bio);
                $em->flush();
            }
        } else {

            // Handle update/creation
            if ($bio) {
                $bio->setContent($about_me);
            } else {
                $new_bio = new UserBio();
                $new_bio->setContent($about_me);
                $new_bio->setUser($user);
                $em->persist($new_bio);
            }
            $em->flush();
        }

        $flash->success('About-me updated!.');

        // Return to user page
        $response = $response->withHeader('Location', '/admin/user/' . $id)->withStatus(302);

        return $response;
    }

    public function userNoteEdit(
        Request $request,
        Response $response,
        EntityManager $em,
        TwigEnvironment $twig,
        FlashMessage $flash,
        int $id,
    ) {
        // Get user
        /** @var User $user */
        $user = $em->getRepository(User::class)->find($id);
        if ($user == null) {
            $flash->warning('User not found.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        // Get post vars
        $post = $request->getParsedBody();

        // Update user note
        $user->setModeratorNote(!empty($post['note']) ? (string) $post['note'] : null);
        $em->flush();

        $flash->success('Note updated!');

        // Return to user page
        $response = $response->withHeader('Location', '/admin/user/' . $id)->withStatus(302);

        return $response;
    }

    public function userDelete(
        Request $request,
        Response $response,
        EntityManager $em,
        FlashMessage $flash,
        Guard $csrf_guard,
        int $id,
        string $token_name,
        string $token_value,
    ) {

        // Check for valid CSRF token
        if (!$csrf_guard->validateToken($token_name, $token_value)) {
            throw new HttpForbiddenException($request);
        }

        // Find user
        $user = $em->getRepository(User::class)->find($id);
        if (!$user) {
            throw new HttpNotFoundException($request);
        }

        // Delete user
        $em->remove($user);
        $em->flush();
        $flash->success('User successfully removed!');

        // Response
        $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

        return $response;
    }

    public function userMailIndex(
        Request $request,
        Response $response,
        EntityManager $em,
        FlashMessage $flash,
        TwigEnvironment $twig,
        int $id,
    ) {
        // Find user
        $user = $em->getRepository(User::class)->find($id);
        if (!$user) {
            $flash->warning('User not found.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        // User must have en email address
        if ($user->getEmail() == null) {
            $flash->warning('This user does not have an email address associated with their account.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        // Show mail page
        $response->getBody()->write(
            $twig->render('admincp/users/user.mail.admincp.html.twig', [
                'user' => $user,
            ])
        );

        return $response;
    }

    public function userMail(
        Request $request,
        Response $response,
        EntityManager $em,
        FlashMessage $flash,
        TwigEnvironment $twig,
        Mailer $mailer,
        int $id,
    ) {
        // Find user
        $user = $em->getRepository(User::class)->find($id);
        if (!$user) {
            $flash->warning('User not found.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        // User must have en email address
        if ($user->getEmail() == null) {
            $flash->warning('This user does not have an email address associated with their account.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        // Get POST data
        $post    = $request->getParsedBody();
        $subject = (string) ($post['subject'] ?? '');
        $content = (string) ($post['content'] ?? '');

        // Mail must not be empty
        if (empty($subject) || empty($content)) {
            $flash->warning('You need to enter a subject and contents');
            $response->getBody()->write(
                $twig->render('admincp/users/user.mail.admincp.html.twig', [
                    'user' => $user,
                ])
            );

            return $response;
        }

        // Send mail
        $mail_id = $mailer->createMailInQueue($user->getEmail(), $subject, $content);
        if (!$mail_id) {

            // Show mail page on failure
            $flash->error('Failed to add the mail to the mail queue');
            $response->getBody()->write(
                $twig->render('admincp/users/user.mail.admincp.html.twig', [
                    'user' => $user,
                ])
            );

            return $response;
        }

        // Success!
        $flash->success('The mail has been added to the queue and will be sent shortly.');
        $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

        return $response;
    }

    public function userAddAward(
        Request $request,
        Response $response,
        EntityManager $em,
        FlashMessage $flash,
        Account $account,
        NotificationCenter $nc,
        int $id,
    ) {

        // Get user
        /** @var User $user */
        $user = $em->getRepository(User::class)->find($id);
        if ($user == null) {
            $flash->warning('User not found.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        // Get POST data
        $post     = $request->getParsedBody();
        $award_id = (string) ($post['award-to-give'] ?? '');
        $info     = (string) ($post['info'] ?? '');

        // Get all possible awards
        $all_awards = Config::get('awards.awards');

        // Make sure award to give is valid
        if (\array_key_exists($award_id, $all_awards) == false) {
            $flash->warning("Invalid award: '$award_id'");
            $response = $response->withHeader('Location', '/admin/user/' . $id)->withStatus(302);

            return $response;
        }

        // Get award data
        $award_data = $all_awards[$award_id];

        // Create award
        $award = new UserAward();
        $award->setUser($user);
        $award->setGiver($account->getUser());
        $award->setAwardId($award_id);
        if (!empty($info)) {
            $award->setInfo($info);
        }

        // Add award to database
        $em->persist($award);
        $em->flush();

        // Clear cache so award is instantly visible
        $em->getConfiguration()->getResultCache()?->clear();

        // Notify the user of the comment that we replied to them
        $nc->sendNotification(
            $user,
            AwardNotification::class,
            [
                'award_name' => $award_data['name'],
                'username'   => $user->getUsername(),
            ]
        );

        // Let admin know the award is given
        $flash->success("Award '{$award_data['name']}' given!");

        // Return to user page
        $response = $response->withHeader('Location', '/admin/user/' . $id)->withStatus(302);

        return $response;
    }

    public function userAwardDelete(
        Request $request,
        Response $response,
        EntityManager $em,
        FlashMessage $flash,
        Account $account,
        Guard $csrf_guard,
        int $id,
        int $award_id,
        string $token_name,
        string $token_value,
    ) {

        // Check for valid CSRF token
        if (!$csrf_guard->validateToken($token_name, $token_value)) {
            throw new HttpForbiddenException($request);
        }

        // Get user
        $user = $em->getRepository(User::class)->find($id);
        if (!$user) {
            $flash->warning('User not found.');
            $response = $response->withHeader('Location', '/admin/user/list')->withStatus(302);

            return $response;
        }

        // Get award
        $award = $em->getRepository(UserAward::class)->find($award_id);
        if (!$award) {
            $flash->warning('Award not found.');
            $response = $response->withHeader('Location', '/admin/user/' . $id)->withStatus(302);

            return $response;
        }

        // Add award to database
        $em->remove($award);
        $em->flush();

        // Clear cache so award is instantly visible
        $em->getConfiguration()->getResultCache()?->clear();

        // Let admin know the award is given
        $flash->success('Award removed!');

        // Return to user page
        $response = $response->withHeader('Location', '/admin/user/' . $id)->withStatus(302);

        return $response;
    }
}
