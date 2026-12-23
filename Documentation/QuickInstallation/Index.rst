.. include:: ../Includes.txt


.. _quick-installation:

==================
Quick Installation
==================

Installing T3AI is quick. Choose one of the ways below. For all
requirements and details, see :ref:`installation`.

.. _quick-installation-composer:

Via Composer using the command line
===================================

..  code-block:: bash
    :caption: Install via Composer

    composer require nitsan/ns-t3ai
    vendor/bin/typo3 extension:setup
    vendor/bin/typo3 cache:flush

Composer also installs EXT:ns_t3af and EXT:ns_license when they are not
already present.

.. _quick-installation-em:

Via the Extensions module
=========================

In classic mode (without Composer) you can use the Extension Manager in the
TYPO3 backend.

1. Open :guilabel:`Admin Tools > Extensions`.
2. Install EXT:ns_license (``ns_license``) and EXT:ns_t3af (``ns_t3af``)
   first. Then search for ``ns_t3ai`` and click
   :guilabel:`Import and Install`.

   If you have the extension as a ZIP file instead, click
   :guilabel:`Upload Extension` and upload it.
3. Activate the extension.
4. Run :guilabel:`Admin Tools > Maintenance > Analyze Database Structure`
   and apply the suggested changes for ``tx_nst3ai_domain_model_customlanguage``.
5. Clear all caches.

You can also download the extension from the
`TYPO3 Extension Repository (TER) <https://extensions.typo3.org/extension/ns_t3ai>`__.

Next: :ref:`quick-configuration`.
