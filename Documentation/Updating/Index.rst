.. include:: ../Includes.txt


.. _updating:

========
Updating
========

Please read this page before you update T3AI to a newer version.

Versioning
==========

The version number uses the format ``major.minor.patch``, for example
``15.0.0``. Check the :ref:`release-notes` for what changed in each version.

Before updating
===============

*  Back up your database and files.
*  Read the :ref:`release-notes` of all versions since your current version.
*  If possible, test the update on a staging system first.
*  Check that EXT:ns_t3af and EXT:ns_license meet the versions required by
   the new release.

Update
======

..  code-block:: bash
    :caption: Update via Composer

    composer update nitsan/ns-t3ai
    vendor/bin/typo3 extension:setup
    vendor/bin/typo3 cache:flush

In classic mode, upload the new version in :guilabel:`Admin Tools >
Extensions`, run :guilabel:`Analyze Database Structure` and clear all
caches.

After updating
==============

Open :guilabel:`AI Universe > AI Assistant`, select a test page and
generate an SEO title. Confirm the provider test in AI Foundation still
succeeds.
