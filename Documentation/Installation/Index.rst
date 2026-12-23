.. include:: ../Includes.txt


.. _installation:

============
Installation
============

.. _requirements:

Requirements
============

*  **TYPO3** 13.4 LTS or 14.3 (or a later 14.x release)
*  **PHP** 8.2 to 8.5
*  **EXT:ns_t3af** (``nitsan/ns-t3af``) 2.0 or newer
*  **EXT:ns_license** (``nitsan/ns-license``) 14.5.0 or a later 14.x version.
   Composer installs both dependencies when they are not already present.
*  Outbound HTTPS to the AI provider configured in AI Foundation, and to
   Pixabay if you save stock photos.
*  A backend user who can edit the pages the assistant should update.

.. _installation-composer:

Composer mode
=============

..  code-block:: bash
    :caption: Install via Composer

    composer require nitsan/ns-t3ai
    vendor/bin/typo3 extension:setup
    vendor/bin/typo3 cache:flush

``extension:setup`` creates the database table
``tx_nst3ai_domain_model_customlanguage`` when the schema compares it.

.. _installation-classic:

Classic mode
============

1. Install EXT:ns_license and EXT:ns_t3af, then EXT:ns_t3ai, in
   :guilabel:`Admin Tools > Extensions`.
2. Run :guilabel:`Admin Tools > Maintenance > Analyze Database Structure`
   and apply the suggested changes.
3. Clear all caches.

.. _installation-next-steps:

Next steps
==========

1. Configure a provider or T3Planet Credits in AI Foundation, see
   :ref:`configuration`.
2. Open :guilabel:`AI Universe > AI Assistant`.

On TYPO3 v14 the page module is :guilabel:`Content > Layout`. On TYPO3 v13
it is :guilabel:`Web > Page`. The T3AI panel on that module is where SEO
suggestions are generated and saved.
