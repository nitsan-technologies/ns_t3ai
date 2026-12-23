.. include:: ../Includes.txt


.. _troubleshooting:

===============
Troubleshooting
===============

``AI Foundation returned an empty response``
   Open :guilabel:`AI Universe`, configure a provider or T3Planet Credits,
   and test that provider. Then try the generation again.

``You are not allowed to edit this page``
   The page is outside your web mount, or your user group cannot edit it.
   See :ref:`access-rights`.

Ask AI Agent says to upgrade to T3AI Premium
   The request is one of the features in :ref:`what-premium-offers`.
   This edition generates the SEO title, description and keywords, and
   can save one Pixabay photo.

``You are not allowed to use T3AI Free``
   Your user group does not have the :guilabel:`AI Assistant` module.

The module is missing from the backend menu
   Check that EXT:ns_t3ai, EXT:ns_t3af and EXT:ns_license are active, that
   your user or group has the module, and clear all caches.

The T3AI panel is missing on the page module
   Select a page that is not hidden. A hidden page does not render the
   panel.

The RTE buttons are missing
   The page TSconfig must use the ``nst3ai`` preset, or a custom preset
   must include the free T3AI toolbar items. Clear the caches after
   changing the preset.

``Add a Pixabay API key``
   Set ``pixabayAccessKey`` under
   :guilabel:`AI Universe > AI Features > Media (images) > Pixabay`.

``Choose a Pixabay photo to save``
   The URL was not an ``https`` address on ``pixabay.com``. Search again
   and save a result from that search.

``Pixabay rate limit reached``
   Wait a moment and save again, or search and pick another photo.

``Missing permission to add files in fileadmin/nst3ai``
   The user group needs file-mount access and permission to add files in
   that folder.

SEO text was generated but the page did not change
   On the page module, generation fills the suggestion list. Save the
   page to store the chosen title, description or keywords. In the
   rich-text editor, insert the result and save the content element.
   The MCP tools write the SEO fields to the page.
