/*
 * dbo.usp_Insert_Darta_SEBON_v2
 * ---------------------------------------------------------------------------
 * Registers one incoming letter (Darta). Same business logic as the original
 * usp_Insert_Darta_SEBON, which is left in place unchanged:
 *   - दर्ता मिति (DARTA_MITI) is today;
 *   - the fiscal year is the fiscal_year_master row whose
 *     fy_startdate..fy_enddate contains DARTA_MITI;
 *   - DARTA_NUMBER = MAX(DARTA_NUMBER) + 1 within that fiscal year (1 for a new FY);
 *   - createon = GETDATE(); the existing trigger trg_Darta_SEBON_Insert writes the audit row.
 *
 * What v2 adds:
 *   - DARTA_MITI is taken from the database clock (GETDATE(), Nepal time)
 *     instead of from PHP (which runs on UTC);
 *   - पत्र मिति (DARTA_PATRA_MITI) must not be after दर्ता मिति;
 *   - every check runs inside the transaction, before the first write;
 *   - the referenced office and user must exist; text lengths are checked
 *     instead of being silently truncated;
 *   - errors keep their own number and a readable message (no RAISERROR wrapper).
 *
 * ACID:
 *   Atomicity   - one transaction, SET XACT_ABORT ON; the insert and its audit
 *                 trigger row commit together or not at all.
 *   Consistency - all checks run before the INSERT; any failure THROWs and
 *                 nothing is written. UIX_Darta_SEBON_FY_Number backs up the numbering.
 *   Isolation   - MAX(DARTA_NUMBER) is read WITH (UPDLOCK, HOLDLOCK), so two
 *                 concurrent calls cannot get the same number; the fiscal year,
 *                 office and user rows are read WITH (HOLDLOCK) so they cannot
 *                 change before the commit.
 *   Durability  - the Darta exists only once COMMIT succeeds; the new ID and
 *                 number are returned through OUTPUT parameters.
 *
 * Error numbers:
 *   50101  No fiscal year contains today's date.
 *   50102  More than one fiscal year contains today's date.
 *   50301  पत्र संख्या (DARTA_PATRA_SANKHYA) is empty.
 *   50302  पत्र संख्या is longer than 255 characters.
 *   50303  पत्र मिति is empty.
 *   50304  पत्र मिति is after दर्ता मिति.
 *   50306  विषय (darta_subject) is empty.
 *   50307  विषय is longer than 500 characters.
 *   50308  The office does not exist.
 *   50501  The user does not exist.
 */
CREATE PROCEDURE dbo.usp_Insert_Darta_SEBON_v2
    @DARTA_PATRA_SANKHYA  NVARCHAR(4000),
    @DARTA_PATRA_MITI     DATE,
    @OfficeList_id        INT,
    @darta_subject        NVARCHAR(4000),
    @darta_user_id        INT,
    @New_Darta_SEBON_ID   INT OUTPUT,
    @New_DARTA_NUMBER     INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    SET @New_Darta_SEBON_ID = NULL;
    SET @New_DARTA_NUMBER   = NULL;

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @DARTA_MITI            DATE = CAST(GETDATE() AS DATE);
        DECLARE @fiscal_year_master_id INT;
        DECLARE @fy_count              INT;
        DECLARE @next_darta_number     INT;

        -- ── Validate (nothing has been written yet) ─────────────────────────
        IF NULLIF(LTRIM(RTRIM(@DARTA_PATRA_SANKHYA)), N'') IS NULL
            THROW 50301, N'पत्र संख्या (Patra Sankhya) is required.', 1;

        IF DATALENGTH(@DARTA_PATRA_SANKHYA) / 2 > 255
            THROW 50302, N'पत्र संख्या (Patra Sankhya) must be 255 characters or fewer.', 1;

        IF @DARTA_PATRA_MITI IS NULL
            THROW 50303, N'पत्र मिति (Patra Miti) is required.', 1;

        IF @DARTA_PATRA_MITI > @DARTA_MITI
            THROW 50304, N'पत्र मिति cannot be after दर्ता मिति.', 1;

        IF NULLIF(LTRIM(RTRIM(@darta_subject)), N'') IS NULL
            THROW 50306, N'विषय (Subject) is required.', 1;

        IF DATALENGTH(@darta_subject) / 2 > 500
            THROW 50307, N'विषय (Subject) must be 500 characters or fewer.', 1;

        IF @OfficeList_id IS NULL
           OR NOT EXISTS (SELECT 1 FROM dbo.OfficeList WITH (HOLDLOCK)
                          WHERE OfficeList_id = @OfficeList_id)
            THROW 50308, N'The selected office was not found. Please select the office again.', 1;

        IF @darta_user_id IS NULL
           OR NOT EXISTS (SELECT 1 FROM dbo.DartaChalaniUsers WITH (HOLDLOCK)
                          WHERE user_id = @darta_user_id)
            THROW 50501, N'Your user account was not found. Please log in again.', 1;

        -- ── Fiscal year from DARTA_MITI (same rule as usp_Insert_Darta_SEBON) ─
        SELECT @fy_count              = COUNT(*),
               @fiscal_year_master_id = MAX(fiscal_year_master_id)
        FROM   dbo.fiscal_year_master WITH (HOLDLOCK)
        WHERE  @DARTA_MITI BETWEEN fy_startdate AND fy_enddate;

        IF @fy_count = 0
            THROW 50101, N'No fiscal year is set up for today''s date. Please ask the administrator to add it.', 1;

        IF @fy_count > 1
            THROW 50102, N'More than one fiscal year covers today''s date. Please ask the administrator to correct the fiscal years.', 1;

        -- ── Next number in that fiscal year, locked against concurrent calls ─
        SELECT @next_darta_number = ISNULL(MAX(DARTA_NUMBER), 0) + 1
        FROM   dbo.Darta_SEBON WITH (UPDLOCK, HOLDLOCK)
        WHERE  fiscal_year_master_id = @fiscal_year_master_id;

        -- ── Write ───────────────────────────────────────────────────────────
        INSERT INTO dbo.Darta_SEBON
        (
            fiscal_year_master_id,
            DARTA_NUMBER,
            DARTA_MITI,
            DARTA_PATRA_SANKHYA,
            DARTA_PATRA_MITI,
            OfficeList_id,
            darta_subject,
            darta_user_id,
            createon
        )
        VALUES
        (
            @fiscal_year_master_id,
            @next_darta_number,
            @DARTA_MITI,
            @DARTA_PATRA_SANKHYA,
            @DARTA_PATRA_MITI,
            @OfficeList_id,
            @darta_subject,
            @darta_user_id,
            GETDATE()
        );

        SET @New_Darta_SEBON_ID = CAST(SCOPE_IDENTITY() AS INT);
        SET @New_DARTA_NUMBER   = @next_darta_number;

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
        SET @New_Darta_SEBON_ID = NULL;
        SET @New_DARTA_NUMBER   = NULL;
        THROW;
    END CATCH
END
