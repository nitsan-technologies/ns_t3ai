.. include:: ../Includes.txt


.. _configuration:

=============
Configuration
=============

T3AI Free does not store its own OpenAI or Gemini key. Text generation uses
the provider configured in **AI Foundation**.

.. _configuration-provider:

AI provider
===========

Open :guilabel:`AI Universe` and configure one of the following:

*  **T3Planet Credits.** When Credits mode is active, free SEO and RTE
   requests are billed on the ``ns_t3ai`` extension key.
*  **Bring your own provider.** Leave the area provider on ``default`` to
   use the AI Foundation default provider, or choose a provider for the SEO
   area and the content area.

Settings stored for this extension:

``defaultProviderForSeo``
   Provider for SEO title, description and keywords. ``default`` uses the
   AI Foundation default.

``defaultProviderForContent``
   Provider for RTE text.

``openAiPromptPrefixPageTitle``
   Instruction used when generating SEO titles.

``openAiPromptPrefixDescription``
   Instruction used when generating meta descriptions.

``openAiPromptPrefixKeywords``
   Instruction used when generating keywords.

``pixabayAccessKey``
   Pixabay API key for stock-photo search.

..  toctree::
   :maxdepth: 2
   :titlesonly:

   AccessRights/Index

A value already stored in the TYPO3 extension configuration is kept when
the AI Foundation value for the same key is still empty.

.. _configuration-pixabay:

Pixabay
=======

Add the Pixabay API key under
:guilabel:`AI Universe > AI Features > Media (images) > Pixabay`
(``pixabayAccessKey``).

Search and save run from Ask AI Agent, see :ref:`user-guide-pixabay`.
The file is stored in the folder ``nst3ai`` on the default file storage.
The download accepts only ``https`` URLs on ``pixabay.com`` or a
``*.pixabay.com`` host.

.. _configuration-rte:

Rich-text editor
================

The extension registers the RTE preset ``nst3ai`` and selects it as
``RTE.default.preset`` and as the preset for ``tt_content.bodytext``.
A site that sets its own RTE preset must include the free T3AI toolbar
items, or editors will not see the buttons.

.. _configuration-access:

Access
======

Who may open the module and who may save a page is described in
:ref:`access-rights`.
