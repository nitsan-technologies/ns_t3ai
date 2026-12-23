.. include:: ../../Includes.txt


.. _access-rights:

=============
Access rights
=============

Administrators can open the AI Assistant and edit any page they can see.
Other backend users need both of the following.

Module access
=============

Give the backend user group the module :guilabel:`AI Assistant`
(``nitsan_nst3ai``), under :guilabel:`AI Universe`.

Without that module permission the SEO, RTE and Pixabay actions respond
with a forbidden message.

Page access
===========

Generating or saving SEO text for a page also checks:

*  the page is inside the user's web mount;
*  the user has page edit permission on that page.

The :guilabel:`SEO` tab hides checks for a page the user may not view.
A hidden page does not show the T3AI panel on the page module.

File access
===========

Saving a Pixabay photo needs permission to add a file in ``fileadmin/nst3ai``,
and permission to create that folder when it does not exist yet.
